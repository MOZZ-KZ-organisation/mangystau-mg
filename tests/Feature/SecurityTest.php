<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_verification_is_limited(): void
    {
        $data = ['email' => 'a@mmg.kz', 'code' => '0000'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/verify-otp', $data)->assertStatus(400);
        }
        $this->postJson('/api/verify-otp', ['email' => 'A@MMG.KZ', 'code' => '0000'])->assertStatus(429);
    }

    public function test_guest_cannot_use_admin_actions(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->put('/admin/accommodation-pages/1/content', [])->assertRedirect(route('voyager.login'));
        $thread = \App\Models\SupportThread::create(['user_id' => 1]);
        $this->post("/admin/support-threads/{$thread->id}/send", ['body' => 'x'])
            ->assertRedirect(route('voyager.login'));
        $this->assertDatabaseCount('support_messages', 0);
        $this->get('/surveys')->assertNotFound();
        $this->get('/test-chat')->assertNotFound();
    }

    public function test_birthdays_require_auth(): void
    {
        $this->getJson('/api/birthdays/today/list')->assertUnauthorized();
    }

    public function test_employee_cannot_change_hr_data(): void
    {
        $role = \TCG\Voyager\Models\Role::create(['name' => 'user', 'display_name' => 'User']);
        $user = User::forceCreate([
            'role_id' => $role->id,
            'name' => 'Иванов', 'email' => 'i@mmg.kz', 'password' => 'secret123',
            'employee_number' => '100', 'phone' => '77000000000',
        ]);
        Sanctum::actingAs($user);

        $this->putJson('/api/user/profile', [
            'name' => 'Другой', 'employee_number' => '999', 'phone' => '77000000000',
        ])->assertOk();

        $this->assertSame('Иванов', $user->fresh()->name);
        $this->assertSame('100', $user->fresh()->employee_number);
    }
}
