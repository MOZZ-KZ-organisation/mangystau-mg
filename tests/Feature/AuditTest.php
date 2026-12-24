<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $role, 'email' => "$role@mmg.kz", 'password' => 'secret123',
        ]);
    }

    public function test_logins_and_changes_are_recorded_without_secrets(): void
    {
        $user = $this->user('user');
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-pass'])->assertUnauthorized();
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret123'])->assertOk();
        $user->update(['name' => 'Новое имя']);

        foreach (['created', 'login_failed', 'login', 'updated'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action]);
        }
        $all = AuditLog::all()->toJson();
        $this->assertStringNotContainsString('secret123', $all);
        $this->assertStringNotContainsString('wrong-pass', $all);
        $this->assertStringNotContainsString($user->password, $all);
    }

    public function test_only_permitted_roles_see_the_journal(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);

        $this->actingAs($this->user('canteen'))->get('/admin/audit')->assertForbidden();
        $this->assertTrue($this->user('it')->hasPermission('browse_audit'));
    }
}
