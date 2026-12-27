<?php

namespace Tests\Feature;

use App\Models\PpeIssue;
use App\Models\PpeType;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class PpeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-08-31 09:00');
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => "Имя $number", 'email' => "$number@mmg.kz", 'password' => 'secret123', 'employee_number' => $number,
        ]);
    }

    private function safety(): User
    {
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);

        return $this->user('safety', 'safety');
    }

    private function type(?int $months = 6): PpeType
    {
        return PpeType::create(['name_ru' => 'Каска', 'name_kz' => 'Дулыға', 'months' => $months]);
    }

    public function test_employee_sees_only_own_current_items(): void
    {
        $this->getJson('/api/ppe')->assertUnauthorized();
        $me = $this->user('100');
        $other = $this->user('101');
        $type = $this->type();
        $make = fn (User $user, ?string $replace, ?string $closed = null) => PpeIssue::create([
            'user_id' => $user->id, 'ppe_type_id' => $type->id, 'size' => '54', 'issued_at' => '2026-01-10', 'replace_at' => $replace, 'closed_at' => $closed,
        ])->id;
        $forever = $make($me, null);
        $late = $make($me, '2027-01-10');
        $early = $make($me, '2026-07-10');
        $make($me, '2026-07-10', '2026-07-11');
        $make($other, '2026-07-10');
        // Скрытый вид остаётся у тех, кому уже выдан
        $type->update(['is_active' => false]);

        Sanctum::actingAs($me);
        $data = $this->getJson('/api/ppe')->assertOk()->json('data');
        $this->assertSame([$early, $late, $forever], array_column($data, 'id'));
        $this->assertSame(['id' => $early, 'name_ru' => 'Каска', 'name_kz' => 'Дулыға', 'size' => '54', 'quantity' => 1,
            'issued_at' => '2026-01-10', 'replace_at' => '2026-07-10'], $data[0]);
        $this->assertNull($data[2]['replace_at']);
    }

    public function test_safety_issues_replaces_and_closes(): void
    {
        $safety = $this->safety();
        $employee = $this->user('100');
        $this->actingAs($safety)->get('/admin/ppe')->assertOk()->assertSee('Сначала добавьте виды');
        $this->post('/admin/ppe/types', ['name_ru' => 'Каска', 'name_kz' => 'Дулыға', 'months' => 6])->assertSessionHasNoErrors();
        $type = PpeType::firstOrFail();

        $form = ['employee_number' => '100', 'ppe_type_id' => $type->id, 'size' => '54', 'quantity' => 2, 'issued_at' => '2026-08-31'];
        foreach ([['employee_number' => 'нет'], ['ppe_type_id' => 99], ['quantity' => 0], ['issued_at' => '2026-09-01'], ['replace_at' => '2026-08-31']] as $bad) {
            $this->post('/admin/ppe', $bad + $form)->assertSessionHasErrors(array_key_first($bad));
        }
        $this->assertDatabaseCount('ppe_issues', 0);
        $this->post('/admin/ppe', $form)->assertSessionHasNoErrors();
        $first = PpeIssue::firstOrFail();
        $this->assertSame([$employee->id, $safety->id, '2027-02-28'], [$first->user_id, $first->issued_by, $first->replace_at->toDateString()]);
        $this->post('/admin/ppe', $form + ['replace_at' => '2026-10-01'])->assertSessionHasNoErrors();
        $this->assertSame('2026-10-01', PpeIssue::latest('id')->first()->replace_at->toDateString());
        $this->get('/admin/ppe?number=100')->assertSee('Имя 100')->assertSee('28.02.2027');
        $this->get('/admin/ppe?number=999')->assertDontSee('Имя 100');
        $this->get('/admin/ppe?show=due')->assertDontSee('Имя 100');

        $this->travelTo('2027-03-01 09:00');
        $this->get('/admin/ppe?show=due')->assertSee('Имя 100')->assertSee('просрочено')->assertSee('Пора менять (2)');
        // Двойное нажатие
        $this->post("/admin/ppe/{$first->id}/replace");
        $this->post("/admin/ppe/{$first->id}/replace");
        $this->assertDatabaseCount('ppe_issues', 3);
        $new = PpeIssue::latest('id')->first();
        $this->assertSame(['54', 2, '2027-03-01', '2027-09-01'], [$new->size, $new->quantity, $new->issued_at->toDateString(), $new->replace_at->toDateString()]);
        $this->assertSame('2027-03-01', $first->fresh()->closed_at->toDateString());

        $this->post("/admin/ppe/{$new->id}/close");
        $this->travel(1)->days();
        $this->post("/admin/ppe/{$new->id}/close");
        $this->assertSame('2027-03-01', $new->fresh()->closed_at->toDateString());
        $this->get('/admin/ppe?show=closed')->assertSee('Списано 01.03.2027');

        $this->post("/admin/ppe/types/{$type->id}/toggle");
        $this->post('/admin/ppe', $form)->assertSessionHasErrors('ppe_type_id');
        $employee->delete();
        $this->get('/admin/ppe')->assertOk()->assertSee('удалён')->assertDontSee('Заменить на новое');
    }

    public function test_status_near_the_replacement_date(): void
    {
        foreach (['2026-08-30' => 'overdue', '2026-08-31' => 'soon', '2026-09-14' => 'soon', '2026-09-15' => 'ok'] as $date => $status) {
            $this->assertSame($status, (new PpeIssue(['replace_at' => $date]))->status(), $date);
        }
        $this->assertSame('ok', (new PpeIssue())->status());
        $this->assertNull($this->type(null)->replaceDate('2026-08-31'));
    }

    public function test_other_roles_cannot_manage_ppe(): void
    {
        $safety = $this->safety();
        $issue = PpeIssue::create(['user_id' => 1, 'ppe_type_id' => $this->type()->id, 'issued_at' => '2026-08-01']);
        $hr = $this->user('hr', 'hr');
        $this->actingAs($hr)->get('/admin/ppe')->assertForbidden();
        foreach (['', '/types', "/types/{$issue->ppe_type_id}/toggle", "/{$issue->id}/replace", "/{$issue->id}/close"] as $path) {
            $this->post("/admin/ppe$path")->assertForbidden();
        }
        $item = new MenuItem(['route' => 'admin.ppe', 'url' => '']);
        $this->assertSame([false, true], [$hr->can('browse', $item), $safety->can('browse', $item)]);
    }
}
