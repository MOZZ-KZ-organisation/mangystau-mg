<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\EmployeeRequest;
use App\Models\Subdivision;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class EmployeeRequestTest extends TestCase
{
    use RefreshDatabase;

    private Subdivision $subdivision;
    private User $boss;
    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 12:00');
        $this->subdivision = Subdivision::create(['name_ru' => 'Цех 1']);
        $this->boss = $this->user('boss');
        $this->worker = $this->user('worker');
        $this->subdivision->update(['manager_id' => $this->boss->id]);
    }

    private function user(string $number, string $role = 'user', ?User $manager = null): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $number, 'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
            'subdivision_id' => $this->subdivision->id, 'manager_id' => $manager?->id,
        ]);
    }

    private function send(User $user, array $data = [])
    {
        Sanctum::actingAs($user->fresh());

        return $this->postJson('/api/requests', $data + [
            'client_key' => uniqid(), 'type' => 'vacation', 'start_date' => '2026-12-20', 'end_date' => '2026-12-25',
        ]);
    }

    private function decide(User $user, int $id, array $data)
    {
        Sanctum::actingAs($user->fresh());

        return $this->postJson("/api/requests/$id/decision", $data);
    }

    public function test_manager_decides_once_and_employee_sees_it(): void
    {
        $id = $this->send($this->worker, ['comment' => 'Личное'])->assertCreated()->json('data.id');

        Sanctum::actingAs($this->boss->fresh());
        $this->getJson('/api/requests')->assertJsonPath('data.is_approver', true)
            ->assertJsonPath('data.incoming.0.employee.name', 'worker')->assertJsonPath('data.mine', []);

        $this->decide($this->boss, $id, ['status' => 'rejected'])->assertUnprocessable();
        $this->decide($this->boss, $id, ['status' => 'rejected', 'comment' => 'Нет замены'])->assertOk();
        $this->decide($this->boss, $id, ['status' => 'approved'])->assertConflict()->assertJsonPath('message', 'REQUEST_CLOSED');
        $this->getJson('/api/requests')->assertJsonCount(1, 'data.incoming');

        Sanctum::actingAs($this->worker->fresh());
        $this->getJson('/api/requests')->assertJsonPath('data.is_approver', false)->assertJsonPath('data.incoming', [])
            ->assertJsonPath('data.approver_name', 'boss')->assertJsonPath('data.mine.0.status', 'rejected')
            ->assertJsonPath('data.mine.0.decision_comment', 'Нет замены')->assertJsonPath('data.mine.0.decided_by', 'boss');
        $this->postJson("/api/requests/$id/cancel")->assertConflict();
        $this->assertStringNotContainsString('Личное', AuditLog::all()->toJson(JSON_UNESCAPED_UNICODE));
    }

    public function test_strangers_cannot_see_or_change_a_request(): void
    {
        $id = $this->send($this->worker)->json('data.id');
        foreach ([$this->worker, $this->user('colleague')] as $user) {
            $this->decide($user, $id, ['status' => 'approved'])->assertNotFound();
        }
        $this->getJson('/api/requests')->assertJsonPath('data.incoming', [])->assertJsonPath('data.mine', []);
        $this->postJson("/api/requests/$id/cancel")->assertNotFound();
        $this->assertSame('pending', EmployeeRequest::find($id)->status);
    }

    public function test_personal_manager_goes_before_the_subdivision_manager(): void
    {
        $director = $this->user('director');
        // Начальник не согласует собственные заявки
        $this->send($this->boss)->assertConflict()->assertJsonPath('message', 'NO_APPROVER');
        $this->boss->forceFill(['manager_id' => $director->id])->save();
        $id = $this->send($this->boss)->assertCreated()->json('data.id');
        $this->decide($this->boss, $id, ['status' => 'approved'])->assertNotFound();
        $this->decide($director, $id, ['status' => 'approved'])->assertOk();

        $other = $this->send($this->user('other', 'user', $director))->json('data.id');
        $this->decide($this->boss, $other, ['status' => 'approved'])->assertNotFound();
        // Новый руководитель получает нерешённые заявки
        User::where('employee_number', 'other')->update(['manager_id' => null]);
        $this->decide($this->boss, $other, ['status' => 'approved'])->assertOk();
    }

    public function test_repeated_sending_does_not_create_a_copy(): void
    {
        $first = $this->send($this->worker, ['client_key' => 'a'])->json('data.id');
        $this->send($this->worker, ['client_key' => 'a'])->assertOk()->assertJsonPath('data.id', $first);
        $this->send($this->worker)->assertConflict()->assertJsonPath('message', 'REQUEST_OVERLAP');
        $this->send($this->worker, ['type' => 'day_off', 'start_date' => '2026-12-25', 'end_date' => '2026-12-25'])->assertConflict();
        $this->send($this->worker, ['start_date' => '2026-12-26', 'end_date' => '2026-12-26'])->assertCreated();

        $this->postJson("/api/requests/$first/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->send($this->worker)->assertCreated();
    }

    public function test_checks_the_fields_of_each_type(): void
    {
        $this->getJson('/api/requests')->assertUnauthorized();
        foreach ([
            ['type' => 'business_trip'], ['start_date' => '2026-12-09'], ['end_date' => '2026-12-19'], ['end_date' => null],
            ['type' => 'certificate'], ['type' => 'certificate', 'certificate_type' => 'x'], ['client_key' => null],
        ] as $data) {
            $this->send($this->worker, $data)->assertUnprocessable();
        }
        $this->send($this->worker, ['type' => 'certificate', 'certificate_type' => 'income'])->assertCreated()
            ->assertJsonPath('data.start_date', null);
        $this->send($this->worker, ['certificate_type' => 'income'])->assertCreated()->assertJsonPath('data.certificate_type', null);
    }

    public function test_hr_sees_requests_and_assigns_managers(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        $this->seed(CabinetRolesSeeder::class);
        $this->send($this->worker, ['comment' => 'Причина']);
        auth()->shouldUse('web');
        $hr = $this->user('hr', 'hr');
        $canteen = $this->user('canteen', 'canteen');

        foreach (['/admin/employee_requests', '/admin/managers'] as $url) {
            $this->actingAs($canteen)->get($url)->assertForbidden();
            $this->actingAs($hr)->get($url)->assertOk();
        }
        $this->get('/admin/employee_requests?status=pending')->assertSee('Причина');
        $this->get('/admin/employee_requests?status=approved')->assertDontSee('Причина');

        // Пункт меню виден только тем, кому открыт раздел
        $item = new MenuItem(['route' => 'admin.employee-requests', 'url' => '']);
        $this->assertTrue($hr->can('browse', $item));
        $this->assertFalse($canteen->can('browse', $item));

        $url = "/admin/managers/subdivisions/{$this->subdivision->id}";
        $this->actingAs($canteen)->post($url, ['manager_number' => 'canteen'])->assertForbidden();
        $this->actingAs($hr)->post($url, ['manager_number' => 'нет такого'])
            ->assertSessionHasErrors(['manager_number' => 'Руководитель с таким табельным номером не найден']);
        $this->post($url, ['manager_number' => 'hr'])->assertSessionHasNoErrors();
        $this->assertSame('hr', $this->worker->fresh()->approver()->name);
        $this->post('/admin/managers', ['employee_number' => 'worker', 'manager_number' => 'worker'])->assertSessionHasErrors();
        $this->post('/admin/managers', ['employee_number' => 'worker', 'manager_number' => 'boss'])->assertSessionHasNoErrors();
        $this->assertSame('boss', $this->worker->fresh()->approver()->name);
        $this->post($url, ['manager_number' => ''])->assertSessionHasNoErrors();
        $this->assertNull($this->subdivision->fresh()->manager_id);
    }
}
