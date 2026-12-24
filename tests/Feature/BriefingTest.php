<?php

namespace Tests\Feature;

use App\Models\Briefing;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class BriefingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $role, 'email' => "$role@mmg.kz", 'password' => 'secret123',
        ]);
    }

    public function test_status_goes_from_pending_to_done_to_expired(): void
    {
        Sanctum::actingAs($this->user('user'));
        $id = Briefing::create([
            'title_ru' => 'a', 'title_kz' => 'b', 'content_ru' => 'c', 'content_kz' => 'd', 'valid_days' => 30,
        ])->id;

        $this->getJson('/api/briefings')->assertJsonPath('data.0.status', 'pending');
        $this->postJson("/api/briefings/$id/complete")->assertOk();
        $this->postJson("/api/briefings/$id/complete")->assertOk();
        $this->assertDatabaseCount('briefing_completions', 1);
        $this->getJson('/api/briefings?lang=kz')->assertJsonPath('data.0.status', 'done')->assertJsonPath('data.0.title', 'b');

        $this->travel(31)->days();
        $this->getJson('/api/briefings')->assertJsonPath('data.0.status', 'expired');
    }

    public function test_only_safety_roles_manage_briefings(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);

        $this->actingAs($this->user('canteen'))->get('/admin/briefing')->assertForbidden();
        $this->assertTrue($this->user('safety')->hasPermission('browse_briefing'));
    }
}
