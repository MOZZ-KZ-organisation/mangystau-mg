<?php

namespace Tests\Feature;

use App\Models\SosSignal;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class SosTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $login): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $login, 'email' => "$login@mmg.kz", 'password' => 'secret123',
        ]);
    }

    public function test_resending_does_not_duplicate_and_others_cannot_see(): void
    {
        $data = ['client_id' => '9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d4e', 'latitude' => 43.65, 'longitude' => 51.17];
        Sanctum::actingAs($this->user('user', 'a'));
        $id = $this->postJson('/api/sos', $data)->assertCreated()->json('data.id');
        $this->postJson('/api/sos', $data)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseCount('sos_signals', 1);

        Sanctum::actingAs($this->user('user', 'b'));
        $this->getJson("/api/sos/$id")->assertNotFound();
    }

    public function test_only_dispatcher_handles_signals(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);
        $signal = SosSignal::create(['user_id' => 1, 'client_id' => '9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d4e']);

        $this->actingAs($this->user('canteen', 'c'))->post("/admin/sos/{$signal->id}/accept")->assertForbidden();
        $this->actingAs($this->user('dispatcher', 'd'))->post("/admin/sos/{$signal->id}/close", ['resolution' => 'ok'])->assertRedirect();
        $this->assertSame('closed', $signal->fresh()->status());
    }

    public function test_late_coordinates_are_added_but_never_replaced(): void
    {
        $id = ['client_id' => '9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d4e'];
        Sanctum::actingAs($this->user('user', 'a'));
        $this->postJson('/api/sos', $id)->assertCreated();
        $this->postJson('/api/sos', $id + ['latitude' => 43.65, 'longitude' => 51.17])->assertOk();
        $this->postJson('/api/sos', $id + ['latitude' => 1, 'longitude' => 1])->assertOk();
        $this->assertDatabaseCount('sos_signals', 1);
        $this->assertEquals(43.65, SosSignal::first()->latitude);
        $this->assertEquals(51.17, SosSignal::first()->longitude);
    }

    public function test_wrong_phone_clock_does_not_lose_the_signal(): void
    {
        Sanctum::actingAs($this->user('user', 'a'));
        foreach (['2099-01-01T00:00:00Z', '1970-01-01T00:00:00Z'] as $i => $time) {
            $this->postJson('/api/sos', ['client_id' => "9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d4$i", 'pressed_at' => $time])
                ->assertCreated();
        }
        $this->assertSame(2, SosSignal::whereNull('pressed_at')->count());

        $time = now()->subHour()->startOfSecond();
        $this->postJson('/api/sos', ['client_id' => '9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d49', 'pressed_at' => $time->utc()->toIso8601String()])
            ->assertCreated();
        $this->assertTrue(SosSignal::latest('id')->first()->pressed_at->equalTo($time));
    }

    public function test_migration_gives_access_and_keeps_other_rights(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);
        $menu = Menu::firstOrCreate(['name' => 'admin']);
        $migration = require database_path('migrations/2026_12_31_100000_add_sos_dispatcher_access.php');
        $migration->down();
        $this->assertDatabaseMissing('permissions', ['key' => 'browse_sos']);

        // Право, которое добавили в админке вручную
        $role = Role::where('name', 'dispatcher')->first();
        $manual = Permission::firstOrCreate(['key' => 'browse_news'], ['table_name' => 'news']);
        $role->permissions()->syncWithoutDetaching([$manual->id]);
        $before = $role->permissions()->pluck('key');

        $migration->up();
        $migration->up();
        $this->assertEqualsCanonicalizing(
            $before->push('browse_sos')->all(),
            $role->permissions()->pluck('key')->all()
        );
        $this->assertSame(1, MenuItem::where(['menu_id' => $menu->id, 'route' => 'admin.sos'])->count());
        $this->actingAs($this->user('dispatcher', 'd'))->get('/admin/sos')->assertOk();
        $this->actingAs($this->user('canteen', 'c'))->get('/admin/sos')->assertForbidden();
    }

    public function test_page_counts_only_signals_nobody_accepted(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);
        foreach ([[], [], ['accepted_at' => now()], ['closed_at' => now()]] as $i => $state) {
            SosSignal::create($state + ['user_id' => 1, 'client_id' => "9d3f6c1a-2b4e-4f7a-9c1d-5e8a7b6c5d4$i"]);
        }
        $this->actingAs($this->user('dispatcher', 'd'))->get('/admin/sos')->assertOk()->assertSee('data-new="2"', false);
    }
}
