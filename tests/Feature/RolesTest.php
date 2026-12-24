<?php

namespace Tests\Feature;

use App\Models\SupportThread;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class RolesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['browse_admin', 'browse_database'] as $key) {
            Permission::firstOrCreate(['key' => $key, 'table_name' => null]);
        }
        Permission::generateFor('support_threads');
        Permission::generateFor('users');
        $admin = Role::create(['name' => 'admin', 'display_name' => 'Admin']);
        $admin->permissions()->sync(Permission::where('key', 'not like', '%_users')->pluck('id'));
        Permission::generateFor('canteen_meals');
        $this->seed(CabinetRolesSeeder::class);
        $this->seed(CabinetRolesSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::forceCreate([
            'role_id' => Role::where('name', $role)->value('id'),
            'name' => $role, 'email' => "$role@mmg.kz", 'password' => 'secret123',
            'employee_number' => $role, 'phone' => '7700' . crc32($role),
        ]);
    }

    public function test_each_cabinet_has_only_its_permissions(): void
    {
        $canteen = $this->userWithRole('canteen');
        $this->assertTrue($canteen->hasPermission('edit_canteen_meals'));
        $this->assertFalse($canteen->hasPermission('read_support_threads'));

        $it = $this->userWithRole('it');
        $this->assertTrue($it->hasPermission('read_support_threads'));
        $this->assertFalse($it->hasPermission('browse_database'));
    }

    public function test_admin_and_it_can_manage_users(): void
    {
        foreach (['admin', 'it'] as $role) {
            $user = $this->userWithRole($role);
            $this->assertTrue($user->hasPermission('edit_users'), $role);
            $this->assertTrue($user->hasPermission('add_users'), $role);
        }
    }

    public function test_only_support_can_reply(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $canteen = $this->userWithRole('canteen');
        $url = '/admin/support-threads/' . SupportThread::create(['user_id' => $canteen->id])->id . '/send';

        $this->actingAs($canteen)->post($url, ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->userWithRole('support'))->post($url, ['body' => 'x'])->assertRedirect();
        $this->assertDatabaseCount('support_messages', 1);
    }
}
