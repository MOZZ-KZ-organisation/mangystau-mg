<?php

namespace Tests\Feature;

use App\Jobs\SendPush;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AppSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class AppSectionTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $name): Role
    {
        return Role::firstOrCreate(['name' => $name], ['display_name' => "Роль $name"]);
    }

    private function user(string $number, string $role = 'user', string ...$extra): User
    {
        $user = User::forceCreate([
            'role_id' => $this->role($role)->id, 'name' => "Имя $number", 'email' => "$number@mmg.kz",
            'employee_number' => $number, 'password' => 'secret123',
        ]);
        $user->roles()->attach(array_map(fn (string $name) => $this->role($name)->id, $extra));

        return $user;
    }

    private function close(string $role, string ...$sections): void
    {
        foreach ($sections as $section) {
            DB::table('role_hidden_sections')->insert(['role_id' => $this->role($role)->id, 'section' => $section]);
        }
    }

    private function admin(): User
    {
        $admin = $this->user('chief', 'it');
        foreach (['browse_admin', 'browse_app_sections'] as $key) {
            $admin->role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => $key])->id]);
        }

        return $admin;
    }

    public function test_everything_is_open_at_first(): void
    {
        Sanctum::actingAs($this->user('1'));
        $this->getJson('/api/user/sections')->assertOk()->assertExactJson(['data' => ['hidden' => []]]);
        $this->getJson('/api/production')->assertOk();
    }

    public function test_server_refuses_a_closed_section(): void
    {
        $this->close('user', 'production', 'requests', 'work_schedule');
        Sanctum::actingAs($this->user('1'));
        $this->assertEqualsCanonicalizing(['production', 'requests', 'work_schedule'],
            $this->getJson('/api/user/sections')->json('data.hidden'));
        $this->getJson('/api/production')->assertForbidden()->assertJson(['message' => 'SECTION_CLOSED']);
        $this->postJson('/api/requests', [])->assertForbidden();
        $this->postJson('/api/requests/1/decision', [])->assertForbidden();
        $this->getJson('/api/work-schedule')->assertForbidden();
        $this->getJson('/api/map-objects')->assertOk();
        // Отметка, сделанная без связи, не должна пропасть
        $this->assertNotSame(403, $this->postJson('/api/shift-check-ins', [])->status());
    }

    public function test_every_section_is_checked_by_the_server(): void
    {
        $checked = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/'))
            ->flatMap(fn ($r) => $r->gatherMiddleware())
            ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'section:'))->map(fn ($m) => substr($m, 8))->unique();
        $this->assertEqualsCanonicalizing(array_keys(AppSections::ALL), $checked->values()->all());
    }

    public function test_one_open_role_is_enough(): void
    {
        $this->close('user', 'production', 'news');
        $this->close('hr', 'news');
        $this->assertSame(['news'], AppSections::hiddenFor($this->user('1', 'user', 'hr')));
        $this->assertSame(['news'], AppSections::hiddenFor($this->user('2', 'hr')));
        // Одна и та же роль указана дважды
        $this->assertCount(2, AppSections::hiddenFor($this->user('3', 'user', 'user')));
    }

    public function test_old_public_addresses_are_checked_when_the_app_sends_a_token(): void
    {
        $this->close('user', 'news');
        $this->getJson('/api/stories')->assertOk();
        $token = $this->user('1')->createToken('t')->plainTextToken;
        $this->getJson('/api/stories', ['Authorization' => "Bearer $token"])->assertForbidden();
    }

    public function test_no_push_about_a_closed_section(): void
    {
        Queue::fake();
        $this->close('user', 'announcements');
        $ids = [];
        foreach ([['1', 'user'], ['2', 'hr'], ['3', 'user', 'hr']] as $i => $args) {
            $user = $this->user(...$args);
            $ids[$i] = DB::table('push_tokens')->insertGetId(['user_id' => $user->id, 'token' => "t$i", 'token_hash' => hash('sha256', "t$i"), 'platform' => 'ios']);
        }
        $sent = function () {
            $ids = [];
            Queue::assertPushed(SendPush::class, function (SendPush $job) use (&$ids) {
                $ids = array_merge($ids, (fn () => $this->tokenIds)->call($job));

                return true;
            });

            return $ids;
        };
        SendPush::toAll(['ru' => 'а', 'kz' => 'а'], ['ru' => 'б', 'kz' => 'б'], 'announcements');
        $this->assertSame([$ids[1], $ids[2]], $sent());
        Queue::fake();
        SendPush::toAll(['ru' => 'а', 'kz' => 'а'], ['ru' => 'б', 'kz' => 'б'], 'briefings');
        $this->assertSame(array_values($ids), $sent());
    }

    public function test_it_changes_sections_of_one_role(): void
    {
        $admin = $this->admin();
        $user = $this->role('user');
        $this->close('user', 'news');
        $this->actingAs($admin)->get('/admin/app_sections')->assertOk()->assertSee('Роль user')->assertSee('закрыто: 1')
            ->assertSee('Суточная добыча');

        $open = array_values(array_diff(array_keys(AppSections::ALL), ['production']));
        $this->actingAs($admin)->post("/admin/app_sections/$user->id", ['open' => $open])->assertRedirect("/admin/app_sections?role=$user->id");
        $this->assertSame(['production'], AppSections::hiddenFor($this->user('1')));
        $this->assertSame([], AppSections::hiddenFor($admin));
        $this->assertSame(['closed' => ['production'], 'opened' => ['news']], AuditLog::where('action', 'app_sections_changed')->sole()->details);

        // Повтор ничего не меняет и не попадает в журнал
        $this->actingAs($admin)->post("/admin/app_sections/$user->id", ['open' => $open]);
        $this->assertSame(1, AuditLog::where('action', 'app_sections_changed')->count());
        $this->actingAs($admin)->post("/admin/app_sections/$user->id", ['open' => ['sos']])->assertSessionHasErrors();
        $this->actingAs($admin)->post("/admin/app_sections/$user->id");
        $this->assertCount(count(AppSections::ALL), AppSections::hiddenFor(User::firstWhere('employee_number', '1')));
    }

    public function test_others_cannot_change_sections(): void
    {
        $hr = $this->user('hr', 'hr');
        $hr->role->permissions()->attach(Permission::firstOrCreate(['key' => 'browse_admin'])->id);
        $this->actingAs($hr)->get('/admin/app_sections')->assertForbidden();
        $this->actingAs($hr)->post("/admin/app_sections/{$hr->role_id}", ['open' => []])->assertForbidden();
        $this->assertDatabaseCount('role_hidden_sections', 0);
    }

    public function test_roles_seeder_keeps_the_permission(): void
    {
        $this->role('admin')->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => 'browse_admin'])->id]);
        $this->seed(\Database\Seeders\CabinetRolesSeeder::class);
        $has = fn (string $role) => $this->role($role)->permissions()->where('key', 'browse_app_sections')->exists();
        $this->assertTrue($has('admin') && $has('it'));
        $this->assertFalse($has('hr'));
    }

    public function test_cabinet_hides_closed_sections(): void
    {
        $this->close('user', 'requests', 'work_schedule');
        $user = $this->user('1');
        $session = ['cabinet' => ['user_id' => $user->id, 'seen_at' => now()->timestamp]];
        $this->withSession($session)->get('/cabinet')->assertOk()->assertDontSee('/cabinet/requests')
            ->assertDontSee('/cabinet/schedule')->assertSee('/cabinet/announcements');
        $this->withSession($session)->get('/cabinet/requests')->assertRedirect('/cabinet');
        $this->withSession($session)->followingRedirects()->get('/cabinet/schedule')->assertSee('закрыт для вашей роли');
        $this->withSession($session)->get('/cabinet/announcements')->assertOk();
    }
}
