<?php

namespace Tests\Feature;

use App\Models\SosSignal;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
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
}
