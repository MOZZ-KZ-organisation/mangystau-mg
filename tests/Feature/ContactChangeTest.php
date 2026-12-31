<?php

namespace Tests\Feature;

use App\Models\ContactChange;
use App\Models\User;
use App\Support\Integrations\Push;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class ContactChangeTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;
    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->worker = $this->user('worker', '77000000001');
        $this->hr = $this->user('hr', '77000000002', 'hr');
        foreach (['browse_admin', 'browse_contact_changes'] as $key) {
            $this->hr->role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => $key], ['table_name' => null])->id]);
        }
    }

    private function user(string $name, string $phone, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id, 'phone' => $phone,
            'name' => $name, 'email' => "$name@mmg.kz", 'employee_number' => $name, 'password' => 'secret123',
        ]);
    }

    private function send(array $data)
    {
        Sanctum::actingAs($this->worker->fresh());

        return $this->putJson('/api/user/profile', $data);
    }

    private function decide(string $status, ?User $by = null, array $data = [])
    {
        $change = ContactChange::latest('id')->first();

        return $this->actingAs(($by ?? $this->hr)->fresh(), 'web')->post("/admin/contact_changes/{$change->id}",
            $data + ['status' => $status, 'phone' => $change->phone, 'email' => $change->email]);
    }

    public function test_contacts_change_only_after_approval(): void
    {
        $this->send(['phone' => '7011112233'])->assertOk()
            ->assertJsonPath('data.phone', '77000000001')
            ->assertJsonPath('data.pending_contacts', ['phone' => '77011112233', 'email' => null]);
        $this->send(['email' => 'new@mmg.kz'])
            ->assertJsonPath('data.pending_contacts', ['phone' => '77011112233', 'email' => 'new@mmg.kz']);
        $this->assertSame(1, ContactChange::count());

        $this->actingAs($this->hr, 'web')->get('/admin/contact_changes')->assertOk()
            ->assertSee('77011112233')->assertSee('77000000001')->assertSee('new@mmg.kz');
        $this->decide('approved')->assertSessionHasNoErrors();

        $this->assertSame(['77011112233', 'new@mmg.kz'], [$this->worker->fresh()->phone, $this->worker->fresh()->email]);
        $this->getJson('/api/user/profile');
        Sanctum::actingAs($this->worker->fresh());
        $this->getJson('/api/user/profile')->assertJsonPath('data.pending_contacts', null);
    }

    public function test_rejected_contacts_are_not_saved_and_decision_is_final(): void
    {
        $this->send(['phone' => '7011112233']);
        $this->decide('rejected')->assertSessionHasNoErrors();
        $this->decide('approved')->assertSessionHasErrors();
        $this->assertSame('77000000001', $this->worker->fresh()->phone);
        $this->assertSame($this->hr->id, (int) ContactChange::first()->decided_by);
    }

    public function test_returning_to_the_current_contact_cancels_the_request(): void
    {
        DB::table('users')->where('id', $this->worker->id)->update(['phone' => '7000000001']);
        $this->send(['phone' => '7000000001'])->assertJsonPath('data.pending_contacts', null);
        $this->assertSame(0, ContactChange::count());

        $this->send(['phone' => '7011112233']);
        $this->send(['phone' => '7000000001'])->assertJsonPath('data.pending_contacts', null);
        $this->assertSame('cancelled', ContactChange::first()->status);
        $this->decide('approved')->assertSessionHasErrors();
    }

    public function test_old_app_does_not_cancel_a_waiting_phone(): void
    {
        $this->send(['phone' => '7011112233']);
        // Старое приложение присылает обрезанный прежний номер вместе с почтой
        $this->send(['email' => 'new@mmg.kz', 'phone' => '7700000000'])
            ->assertJsonPath('data.pending_contacts.phone', '77011112233');
    }

    public function test_hr_approves_exactly_what_was_shown(): void
    {
        $this->send(['phone' => '7011112233']);
        $this->decide('approved', null, ['phone' => '77019999999'])->assertSessionHasErrors();
        $this->assertSame('77000000001', $this->worker->fresh()->phone);
    }

    public function test_contact_taken_meanwhile_is_refused(): void
    {
        $this->send(['phone' => '7011112233', 'email' => 'new@mmg.kz']);
        $other = $this->user('other', '77011112233');
        $this->decide('approved')->assertSessionHasErrors();
        $other->update(['phone' => '77015555555', 'email' => 'new@mmg.kz']);
        $this->decide('approved')->assertSessionHasErrors();
        $this->assertSame('worker@mmg.kz', $this->worker->fresh()->email);
    }

    public function test_only_hr_decides_and_not_for_itself(): void
    {
        $this->send(['phone' => '7011112233']);
        $this->decide('approved', $this->worker);
        $this->assertSame('pending', ContactChange::first()->status);

        $this->worker = $this->hr;
        $this->send(['phone' => '7014445566']);
        $this->decide('approved')->assertSessionHasErrors();
        $this->assertSame('77000000002', $this->hr->fresh()->phone);
    }

    public function test_employee_gets_a_push_without_personal_data(): void
    {
        $sent = [];
        $this->mock(Push::class)->shouldReceive('sendTo')->andReturnUsing(function ($tokens, $title, $body, $route) use (&$sent) {
            $sent[] = [$tokens->pluck('user_id')->all(), $body['ru'], $route];

            return 1;
        });
        DB::table('push_tokens')->insert(['user_id' => $this->worker->id, 'token' => 't', 'token_hash' => 'h', 'platform' => 'ios', 'locale' => 'ru']);
        $this->send(['phone' => '7011112233']);
        $this->decide('approved');
        $this->assertEquals([[[$this->worker->id], 'Кадры подтвердили изменение', 'editProfile']], $sent);
    }
}
