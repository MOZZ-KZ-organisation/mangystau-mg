<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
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

    public function test_every_action_has_a_name_and_a_filter(): void
    {
        $admin = $this->user('admin');
        foreach (['browse_admin', 'browse_audit'] as $key) {
            $admin->role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => $key], ['table_name' => null])->id]);
        }
        $this->actingAs($admin);
        foreach (['app_sections_changed' => 'Разделы приложения', 'terminal_activated' => 'Подключение терминала', 'exchange_retry' => 'Повтор обмена'] as $action => $name) {
            Audit::write($action, 'Test:1');
            $this->get("/admin/audit?action=$action")->assertOk()
                ->assertSee("<td>$name</td>", false)
                ->assertSee("<option value=\"$action\" selected>$name</option>", false)
                ->assertDontSee("<td>$action</td>", false);
        }
    }
}
