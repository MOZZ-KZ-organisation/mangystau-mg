<?php

namespace Tests\Feature;

use App\Models\Briefing;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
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

    private function safety(): User
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);

        return $this->user('safety');
    }

    public function test_text_is_corrected_without_losing_marks(): void
    {
        $safety = $this->safety();
        $old = ['title_ru' => 'Опечтка', 'title_kz' => 'b', 'content_ru' => 'c', 'content_kz' => 'd', 'valid_days' => 30];
        $briefing = Briefing::create($old);
        $briefing->completions()->create(['user_id' => $safety->id, 'completed_at' => now()]);
        Queue::fake();
        $url = "/admin/briefing/$briefing->id";

        $this->actingAs($safety)->get("$url/edit")->assertOk()->assertSee('Опечтка')->assertSee('Сохранить');
        $this->post($url, ['title_ru' => ''] + $old)->assertSessionHasErrors('title_ru');
        $this->post($url, ['title_ru' => 'Опечатка', 'valid_days' => ''] + $old)->assertRedirect('/admin/briefing');

        $this->assertSame(['Опечатка', null], [$briefing->refresh()->title_ru, $briefing->valid_days]);
        $this->assertTrue($briefing->is_active);
        $this->assertDatabaseCount('briefing_completions', 1);
        Queue::assertNothingPushed();
        $this->get('/admin/briefing')->assertOk()->assertSee('Новый инструктаж')->assertSee("$url/edit");

        $canteen = $this->user('canteen');
        $this->actingAs($canteen)->get("$url/edit")->assertForbidden();
        $this->post($url, $old)->assertForbidden();
    }

    public function test_report_shows_who_has_not_passed(): void
    {
        $this->travelTo('2027-01-31 12:00:00');
        $safety = $this->safety();
        $briefing = Briefing::create(['title_ru' => 'a', 'title_kz' => 'b', 'content_ru' => 'c', 'content_kz' => 'd', 'valid_days' => 30]);
        // Сотрудник => сколько дней назад проходил
        $marks = ['Свежий' => [5], 'Истёкший' => [31], 'Повторный' => [90, 1], 'Последний день' => [30], 'Новичок' => [], 'Уволенный' => []];
        foreach ($marks as $name => $days) {
            $user = $this->user('user' . count(User::all()));
            $user->forceFill(['name' => $name, 'employee_number' => "n$user->id", 'access_blocked_at' => $name === 'Уволенный' ? now() : null])->save();
            foreach ($days as $day) {
                $briefing->completions()->create(['user_id' => $user->id, 'completed_at' => now()->subDays($day)]);
            }
        }
        $names = fn ($response) => $response->assertOk()->viewData('users')->pluck('name')->all();
        $url = "/admin/briefing/$briefing->id";
        $this->actingAs($safety);

        $this->assertCount(7, $names($this->get($url)));
        $this->assertEqualsCanonicalizing(['Истёкший', 'Новичок', 'safety'], $names($page = $this->get("$url?show=missing")));
        $page->assertSee('Не прошли (3)')->assertSee('Все (7)')->assertSee('Срок истёк');
        // В списке нет никого, кого страница сама считает прошедшим
        $page->assertDontSee('<td>Пройден</td>', false);

        $number = User::where('name', 'Истёкший')->value('employee_number');
        $this->assertSame(['Истёкший'], $names($this->get("$url?show=missing&number=$number")));
        $this->get("$url?number=none")->assertOk()->assertSee('Сотрудников нет');

        $briefing->update(['valid_days' => null]);
        $this->assertEqualsCanonicalizing(['Новичок', 'safety'], $names($this->get("$url?show=missing")));
    }

    public function test_only_safety_roles_manage_briefings(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);

        $this->actingAs($this->user('canteen'))->get('/admin/briefing')->assertForbidden();
        $this->assertTrue($this->user('safety')->hasPermission('browse_briefing'));
    }
}
