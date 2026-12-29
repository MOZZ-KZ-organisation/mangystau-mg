<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class SecondFactorTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $model = Role::firstOrCreate(['name' => $role], ['display_name' => $role]);
        $model->permissions()->syncWithoutDetaching(
            [Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null])->id]
        );

        return User::forceCreate([
            'role_id' => $model->id, 'name' => $role, 'email' => "$role@mmg.kz", 'password' => 'secret123',
        ]);
    }

    public function test_codes_match_the_rfc_example(): void
    {
        // RFC 6238: секрет «12345678901234567890», время 59 секунд
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }

    public function test_service_role_must_confirm_before_using_admin(): void
    {
        config(['auth.admin_2fa' => true]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAs($this->user('admin'));

        $this->get('/admin/audit')->assertRedirect(route('admin.second-factor'));
        $page = $this->get('/admin/second-factor')->assertOk();
        $secret = session('second_factor_new');
        $page->assertSee("secret=$secret", false);
        $this->post('/admin/second-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/admin/second-factor', ['code' => Totp::code($secret, intdiv(now()->getTimestamp(), 30))])
            ->assertRedirect('/admin');

        $this->assertNotSame($secret, User::first()->two_factor_secret);
        $this->assertArrayNotHasKey('two_factor_secret', User::first()->toArray());
        $this->assertNotSame(route('admin.second-factor'), $this->get('/admin/audit')->headers->get('Location'));
    }

    public function test_logout_forgets_the_key_and_the_confirmation(): void
    {
        config(['auth.admin_2fa' => true]);
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $user = $this->user('admin');
        $this->actingAs($user)->withSession(['second_factor' => $user->id, 'second_factor_new' => 'ABC']);

        $this->post('/admin/logout')->assertRedirect(route('voyager.login'))
            ->assertSessionMissing('second_factor')->assertSessionMissing('second_factor_new');
        $this->assertGuest();
    }

    public function test_other_roles_and_disabled_setting_are_not_affected(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/second-factor')->assertOk();
        $this->assertNotSame(route('admin.second-factor'), $this->get('/admin/audit')->headers->get('Location'));

        config(['auth.admin_2fa' => true]);
        $this->actingAs($this->user('canteen'));
        $this->assertNotSame(route('admin.second-factor'), $this->get('/admin/audit')->headers->get('Location'));
    }
}
