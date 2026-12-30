<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContactChange;
use App\Models\EmailVerificationCode;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

/** Увольнение: закрыты все способы входа */
class EmployeeAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;
    private User $hr;
    private User $it;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->worker = $this->user('worker');
        $this->hr = $this->user('hr', 'hr');
        $this->it = $this->user('it', 'it');
        foreach ([$this->hr, $this->it] as $user) {
            foreach (['browse_admin', 'browse_employee_access', 'browse_terminals'] as $key) {
                $user->role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => $key], ['table_name' => null])->id]);
            }
        }
    }

    private function user(string $name, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id, 'birth_date' => today()->subYears(30),
            'name' => $name, 'email' => "$name@mmg.kz", 'employee_number' => $name, 'password' => 'secret123',
        ]);
    }

    private function change(string $action, User $target, ?User $by = null)
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs(($by ?? $this->hr)->fresh(), 'web')
            ->post('/admin/employee_access', ['employee_number' => $target->employee_number, 'action' => $action]);
    }

    private function assertToken(string $token, int $status): void
    {
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->flushSession();
        $this->withToken($token)->getJson('/api/user/profile')->assertStatus($status);
        // Следующий запрос начинается без этого сотрудника
        $this->app['auth']->forgetGuards();
        $this->app['auth']->shouldUse('web');
        $this->withoutToken();
    }

    private function device(): UserDevice
    {
        return UserDevice::create([
            'id' => (string) Str::uuid(), 'user_id' => $this->worker->id,
            'secret_hash' => hash('sha256', 'secret'), 'pin_hash' => Hash::make('1234'),
        ]);
    }

    public function test_block_ends_sessions_and_closes_every_login(): void
    {
        Mail::fake();
        config(['services.sms.driver' => 'stub', 'services.sms.stub_code' => '654321', 'services.sms.stub_users' => (string) $this->worker->id]);
        $device = $this->device();
        $token = $device->issueToken($this->worker);
        $emailToken = $this->worker->createToken('auth_token')->plainTextToken;
        $this->assertToken($token, 200);
        DB::table('push_tokens')->insert(['user_id' => $this->worker->id, 'token' => 't', 'token_hash' => 'h', 'platform' => 'ios', 'locale' => 'ru']);
        ContactChange::request($this->worker, ['phone' => '77011112233']);

        $this->change('block', $this->worker)->assertSessionHasNoErrors();

        $this->assertToken($token, 401);
        $this->assertToken($emailToken, 401);
        $this->assertSame(0, DB::table('push_tokens')->count());
        $this->assertSame('cancelled', ContactChange::first()->status);
        $this->assertNotNull($this->worker->fresh()->pass_blocked_at);

        $this->postJson('/api/pin-login', ['device_id' => $device->id, 'device_secret' => 'secret', 'pin' => '1234'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => 'worker@mmg.kz', 'password' => 'secret123'])->assertUnauthorized();
        $this->postJson('/api/forgot-password', ['email' => 'worker@mmg.kz'])->assertOk();
        Mail::assertNothingOutgoing();
        EmailVerificationCode::updateOrCreate(['email' => 'worker@mmg.kz'], ['code' => 1234, 'expires_at' => now()->addMinutes(5)]);
        $this->postJson('/api/verify-otp', ['email' => 'worker@mmg.kz', 'code' => '1234'])->assertNotFound();
        $this->postJson('/api/activation/start', ['identifier' => 'worker'])->assertOk();
        $this->assertSame(0, DB::table('sms_codes')->count());
        $this->assertSame(0, $this->worker->tokens()->count());

        $this->assertTrue(AuditLog::where('subject', 'User:' . $this->worker->id)->where('user_id', $this->hr->id)->exists());
    }

    public function test_token_issued_at_the_same_moment_does_not_work(): void
    {
        $this->change('block', $this->worker);
        $this->assertToken($this->worker->createToken('auth_token')->plainTextToken, 401);
    }

    public function test_others_keep_working_and_login_still_works(): void
    {
        $other = $this->user('other');
        $token = $other->createToken('auth_token')->plainTextToken;
        $this->change('block', $this->worker);
        $this->assertToken($token, 200);
        $this->postJson('/api/login', ['email' => 'other@mmg.kz', 'password' => 'secret123'])->assertOk();
        $this->postJson('/api/login', ['email' => 'other@mmg.kz', 'password' => 'wrong-password'])->assertUnauthorized();
    }

    public function test_unblock_opens_login_but_keeps_an_earlier_pass_block(): void
    {
        $this->change('block', $this->worker);
        $this->change('unblock', $this->worker)->assertSessionHasNoErrors();
        $this->assertNull($this->worker->fresh()->pass_blocked_at);
        $this->postJson('/api/login', ['email' => 'worker@mmg.kz', 'password' => 'secret123'])->assertOk();

        $this->worker->forceFill(['pass_blocked_at' => now()->subDay()])->save();
        $this->change('block', $this->worker);
        $this->change('unblock', $this->worker);
        $this->assertNotNull($this->worker->fresh()->pass_blocked_at);
    }

    public function test_pass_of_a_blocked_employee_is_not_opened_separately(): void
    {
        $this->change('block', $this->worker);
        $this->post('/admin/terminals/pass', ['employee_number' => 'worker', 'action' => 'unblock'])->assertSessionHasErrors();
        $this->assertNotNull($this->worker->fresh()->pass_blocked_at);
    }

    public function test_admin_panel_closes_at_once(): void
    {
        $this->actingAs($this->hr, 'web')->get('/admin/employee_access')->assertOk();
        $this->hr->blockAccess();
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->hr->fresh(), 'web')->get('/admin/employee_access')->assertRedirect(route('voyager.login'));
        $this->assertGuest('web');
    }

    public function test_hr_cannot_block_itself_or_the_admin_panel_staff(): void
    {
        $this->change('block', $this->hr)->assertSessionHasErrors();
        $this->change('block', $this->it)->assertSessionHasErrors();
        $this->assertNull($this->it->fresh()->access_blocked_at);
        $this->change('block', $this->hr, $this->it)->assertSessionHasNoErrors();
        $this->assertNotNull($this->hr->fresh()->access_blocked_at);
    }

    public function test_employee_has_no_access_to_the_page(): void
    {
        $this->change('block', $this->it, $this->worker);
        $this->assertNull($this->it->fresh()->access_blocked_at);
    }

    public function test_blocked_manager_and_birthdays(): void
    {
        $this->worker->forceFill(['manager_id' => $this->it->id])->save();
        $this->assertTrue($this->worker->fresh()->approver()->is($this->it));
        $this->it->blockAccess();
        $this->assertNull($this->worker->fresh()->approver());

        $token = $this->worker->createToken('auth_token')->plainTextToken;
        $this->withToken($token)->getJson('/api/birthdays/today')->assertJsonPath('count', 2);
        $this->assertCount(2, $this->withToken($token)->getJson('/api/birthdays/today/list')->json('data'));
    }
}
