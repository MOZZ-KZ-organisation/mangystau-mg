<?php

namespace Tests\Feature;

use App\Jobs\SendPush;
use App\Models\AuditLog;
use App\Models\MedicalExam;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class MedicalExamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->travelTo('2027-01-10 09:00');
    }

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id, 'name' => "Имя $number",
            'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
        ]);
    }

    private function staff(string $role): User
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        (new CabinetRolesSeeder())->run();

        return $this->user($role, $role);
    }

    public function test_employee_sees_only_own_date(): void
    {
        $this->getJson('/api/medical-exam')->assertUnauthorized();
        $me = $this->user('100');
        MedicalExam::create(['user_id' => $this->user('101')->id, 'due_at' => '2027-05-01']);
        Sanctum::actingAs($me);
        $this->getJson('/api/medical-exam')->assertOk()->assertExactJson(['data' => null]);
        MedicalExam::create(['user_id' => $me->id, 'passed_at' => '2026-03-01', 'due_at' => '2027-03-01']);
        $this->getJson('/api/medical-exam')->assertExactJson(['data' => ['passed_at' => '2026-03-01', 'due_at' => '2027-03-01']]);
    }

    public function test_staff_sets_one_date_for_many(): void
    {
        $hr = $this->staff('hr');
        [$a, $b] = [$this->user('100'), $this->user('101')];
        foreach ([$a, $b] as $user) {
            DB::table('push_tokens')->insert(['user_id' => $user->id, 'token' => "t$user->id", 'token_hash' => hash('sha256', "t$user->id"), 'platform' => 'ios', 'locale' => 'ru']);
        }
        Queue::fake();
        $form = ['numbers' => "100, 101;\n100", 'passed_at' => '2027-01-09', 'due_at' => '2028-01-09'];
        $this->actingAs($hr)->post('/admin/medical_exams', $form)->assertSessionHasNoErrors();
        $this->assertSame(['2028-01-09', '2028-01-09'], MedicalExam::all()->map(fn ($e) => $e->due_at->toDateString())->all());
        Queue::assertPushed(SendPush::class, 1);
        // Повтор ничего не меняет и никого не беспокоит
        $lastAudit = AuditLog::max('id');
        $this->post('/admin/medical_exams', $form)->assertSessionHasNoErrors();
        Queue::assertPushed(SendPush::class, 1);
        $this->assertSame(0, AuditLog::where('id', '>', $lastAudit)->where('subject', 'like', '%MedicalExam%')->count());

        $this->post('/admin/medical_exams', ['numbers' => '100', 'due_at' => '2027-02-09'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('medical_exams', 2);
        Queue::assertPushed(SendPush::class, 2);
        $this->get('/admin/medical_exams?show=due')->assertSee('Имя 100')->assertSee('09.02.2027')->assertDontSee('Имя 101')->assertSee('просрочен (1)');
        $this->get('/admin/medical_exams?number=101')->assertSee('Имя 101')->assertDontSee('Имя 100');
        $a->blockAccess();
        $this->get('/admin/medical_exams')->assertDontSee('Имя 100')->assertSee('просрочен (0)');

        $this->post('/admin/medical_exams/' . MedicalExam::where('user_id', $b->id)->value('id'))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('medical_exams', ['user_id' => $b->id]);
    }

    public function test_a_mistake_saves_nothing(): void
    {
        $safety = $this->staff('safety');
        $this->user('100');
        $form = ['numbers' => '100', 'passed_at' => '2027-01-09', 'due_at' => '2028-01-09'];
        $this->actingAs($safety);
        foreach ([['passed_at' => '2027-01-11'], ['due_at' => '2027-01-09'], ['due_at' => ''], ['numbers' => '']] as $bad) {
            $this->post('/admin/medical_exams', $bad + $form)->assertSessionHasErrors(array_key_first($bad));
        }
        $this->post('/admin/medical_exams', ['numbers' => ' , '] + $form)->assertSessionHasErrors();
        $this->post('/admin/medical_exams', ['numbers' => '100 777'] + $form)->assertSessionHasErrors();
        $this->get('/admin/medical_exams')->assertSee('Не найдены сотрудники: 777');
        $this->assertDatabaseCount('medical_exams', 0);
    }

    public function test_status_near_the_date(): void
    {
        foreach (['2027-01-09' => 'overdue', '2027-01-10' => 'soon', '2027-02-09' => 'soon', '2027-02-10' => 'ok'] as $date => $status) {
            $this->assertSame($status, (new MedicalExam(['due_at' => $date]))->status(), $date);
        }
    }

    public function test_other_roles_have_no_access(): void
    {
        $safety = $this->staff('safety');
        $publisher = $this->user('publisher', 'publisher');
        $exam = MedicalExam::create(['user_id' => $safety->id, 'due_at' => '2027-05-01']);
        $this->actingAs($publisher)->get('/admin/medical_exams')->assertForbidden();
        $this->post('/admin/medical_exams')->assertForbidden();
        $this->post("/admin/medical_exams/$exam->id")->assertForbidden();
        $item = new MenuItem(['route' => 'admin.medical-exams', 'url' => '']);
        $this->assertSame([false, true], [$publisher->can('browse', $item), $safety->can('browse', $item)]);
    }
}
