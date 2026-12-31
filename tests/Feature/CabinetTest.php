<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Briefing;
use App\Models\Consent;
use App\Models\EmployeeRequest;
use App\Models\MedicalExam;
use App\Models\PpeIssue;
use App\Models\PpeType;
use App\Models\Subdivision;
use App\Models\User;
use App\Models\WorkDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class CabinetTest extends TestCase
{
    use RefreshDatabase;

    private array $sms = [];
    private Subdivision $subdivision;
    private User $boss;
    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 12:00');
        config(['services.sms.driver' => 'log']);
        Log::listen(fn ($m) => $this->sms[] = $m->message);
        $this->subdivision = Subdivision::create(['name_ru' => 'Цех 1', 'name_kz' => '1-цех']);
        $this->boss = $this->user('boss');
        $this->worker = $this->user('worker');
        $this->subdivision->update(['manager_id' => $this->boss->id]);
    }

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => "Имя $number", 'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
            'phone' => '7700' . random_int(1000000, 9999999), 'subdivision_id' => $this->subdivision->id,
        ]);
    }

    private function signIn(string $number): void
    {
        $this->post('/cabinet/login', ['identifier' => $number, 'consent' => '1'])->assertRedirect('/cabinet/code');
        preg_match('/(\d{6})$/', end($this->sms), $m);
        $this->post('/cabinet/code', ['code' => $m[1]])->assertRedirect('/cabinet');
    }

    /** Следующий запрос начинается без сотрудника в памяти, как на сервере */
    private function forgetUser(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_login_by_sms_opens_only_the_cabinet(): void
    {
        $admin = $this->user('chief', 'admin');
        $admin->role->permissions()->attach(Permission::firstOrCreate(['key' => 'browse_admin']));
        $this->get('/cabinet')->assertRedirect('/cabinet/login');
        $this->signIn('chief');
        $this->forgetUser();
        $this->get('/cabinet')->assertOk()->assertSee('Имя chief')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString('no-store', $this->get('/cabinet')->headers->get('Cache-Control'));
        $this->assertDatabaseCount('consents', 1);
        $this->assertSame($admin->id, AuditLog::where('action', 'login')->sole()->user_id);

        // SMS-код не должен открывать админку
        $this->forgetUser();
        $this->get('/admin')->assertRedirect(route('voyager.login'));

        $this->post('/cabinet/logout')->assertRedirect('/cabinet/login');
        $this->forgetUser();
        $this->get('/cabinet')->assertRedirect('/cabinet/login');
    }

    public function test_code_is_checked_and_used_once(): void
    {
        $this->get('/cabinet/code')->assertRedirect('/cabinet/login');
        $this->post('/cabinet/login', ['identifier' => 'worker'])->assertSessionHasErrors('consent');
        $this->assertSame([], $this->sms);

        // Незнакомый номер выглядит так же
        $this->post('/cabinet/login', ['identifier' => 'nobody', 'consent' => '1'])->assertRedirect('/cabinet/code');
        $this->assertSame([], $this->sms);

        $this->post('/cabinet/login', ['identifier' => 'worker', 'consent' => '1']);
        preg_match('/(\d{6})$/', end($this->sms), $m);
        $wrong = $m[1] === '000000' ? '111111' : '000000';
        $this->from('/cabinet/code')->post('/cabinet/code', ['code' => $wrong])->assertSessionHasErrors('wrong_code');
        $this->get('/cabinet/code')->assertSee('Неверный код');
        foreach (range(1, 4) as $i) {
            $this->post('/cabinet/code', ['code' => $wrong]);
        }
        $this->post('/cabinet/code', ['code' => $m[1]])->assertSessionHasErrors('wrong_code');
        $this->get('/cabinet')->assertRedirect('/cabinet/login');
        $this->assertSame(0, Consent::count());
    }

    public function test_too_many_attempts_show_a_readable_text(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/cabinet/login', ['identifier' => 'worker', 'consent' => '1'])->assertRedirect('/cabinet/code');
        }
        $this->post('/cabinet/login', ['identifier' => 'worker', 'consent' => '1'])->assertRedirect('/cabinet/login');
        $this->get('/cabinet/login')->assertSee('Слишком много попыток');
        // Лимит общий с приложением
        $this->postJson('/api/activation/start', ['identifier' => 'worker'])->assertStatus(429);
    }

    public function test_session_ends_when_idle_or_blocked(): void
    {
        $this->signIn('worker');
        $this->travel(29)->minutes();
        $this->get('/cabinet')->assertOk();
        $this->travel(29)->minutes();
        $this->get('/cabinet')->assertOk();
        $this->travel(31)->minutes();
        $this->get('/cabinet')->assertRedirect('/cabinet/login');
        $this->get('/cabinet/login')->assertSee('Сеанс закончился');

        $this->signIn('worker');
        $this->worker->blockAccess();
        $this->get('/cabinet/requests')->assertRedirect('/cabinet/login');
    }

    public function test_shows_own_data_in_both_languages(): void
    {
        foreach ([$this->worker, $this->boss] as $i => $user) {
            WorkDay::create(['user_id' => $user->id, 'date' => '2026-12-1' . ($i + 1), 'type' => 'day', 'starts_at' => "0$i:15", 'ends_at' => '20:00', 'planned_hours' => 11.5]);
            MedicalExam::create(['user_id' => $user->id, 'due_at' => "2026-12-2$i"]);
        }
        $type = PpeType::create(['name_ru' => 'Каска', 'name_kz' => 'Дулыға']);
        PpeIssue::create(['user_id' => $this->worker->id, 'ppe_type_id' => $type->id, 'quantity' => 1, 'issued_at' => '2026-01-10', 'replace_at' => '2026-12-09']);
        PpeIssue::create(['user_id' => $this->boss->id, 'ppe_type_id' => $type->id, 'quantity' => 1, 'issued_at' => '2026-02-11']);
        Announcement::create(['title_ru' => 'Собрание <b>', 'title_kz' => 'Жиналыс', 'body_ru' => 'Текст', 'body_kz' => 'Мәтін']);
        $this->signIn('worker');

        $this->get('/cabinet')->assertSee('11.12.2026, 00:15–20:00')->assertDontSee('12.12.2026')->assertSee('Пройти до 20.12.2026')->assertSee('Цех 1')
            ->assertSee('Каска')->assertSee('09.12.2026')->assertSee('Пора заменить')->assertDontSee('11.02.2026');
        $this->get('/cabinet/schedule')->assertSee('00:15')->assertDontSee('01:15')->assertSee('11,5')->assertSee('month=2027-01');
        $this->get('/cabinet/schedule?month=2027-01')->assertSee('графика пока нет');
        $this->get('/cabinet/schedule?month=13')->assertOk()->assertSee('12.2026');
        $this->get('/cabinet/announcements')->assertSee('Собрание <b>');

        $this->get('/cabinet/language/kk')->assertRedirect();
        $this->get('/cabinet')->assertSee('1-цех')->assertSee('Күндізгі ауысым');
        $this->get('/cabinet/announcements')->assertSee('Жиналыс')->assertDontSee('Собрание');
        $this->get('/cabinet/language/en')->assertNotFound();
    }

    public function test_request_goes_to_the_manager_and_back(): void
    {
        $vacation = ['client_key' => 'a', 'type' => 'vacation', 'start_date' => '2026-12-20', 'end_date' => '2026-12-25'];
        $this->signIn('worker');
        $this->get('/cabinet/requests')->assertSee('Согласует: Имя boss')->assertDontSee('На согласование');
        $this->from('/cabinet/requests')->post('/cabinet/requests', ['end_date' => '2026-12-01'] + $vacation)->assertSessionHasErrors('end_date');
        $this->get('/cabinet/requests')->assertSee('конец не может быть раньше');
        $this->post('/cabinet/requests', $vacation)->assertSessionHas('done');
        $this->post('/cabinet/requests', $vacation)->assertSessionHas('done');
        $id = EmployeeRequest::sole()->id;
        $this->assertSame($this->worker->id, AuditLog::where('subject', "EmployeeRequest:$id")->sole()->user_id);
        $this->post('/cabinet/requests', ['client_key' => 'b'] + $vacation)->assertSessionHasErrors('REQUEST_OVERLAP');
        $this->get('/cabinet/requests')->assertSee('уже есть заявка');
        // Своё решение принять нельзя
        $this->post("/cabinet/requests/$id/decision", ['status' => 'approved'])->assertNotFound();

        $this->post('/cabinet/logout');
        $this->signIn('boss');
        $this->get('/cabinet')->assertSee('ждут вашего решения: 1');
        $this->get('/cabinet/requests')->assertSee('Имя worker');
        $this->post("/cabinet/requests/$id/cancel")->assertNotFound();
        $this->post("/cabinet/requests/$id/decision", ['status' => 'rejected'])->assertSessionHasErrors('comment');
        $this->post("/cabinet/requests/$id/decision", ['status' => 'rejected', 'comment' => 'Нет замены'])->assertSessionHas('done');
        $this->post("/cabinet/requests/$id/decision", ['status' => 'approved'])->assertSessionHasErrors('REQUEST_CLOSED');

        $this->post('/cabinet/logout');
        $this->signIn('worker');
        $this->get('/cabinet/requests')->assertSee('Отклонена')->assertSee('Нет замены');
        $this->post('/cabinet/requests', ['client_key' => 'c', 'type' => 'certificate', 'certificate_type' => 'income'])->assertSessionHas('done');
        $this->post('/cabinet/requests/' . EmployeeRequest::latest('id')->first()->id . '/cancel')->assertSessionHas('done');
        $this->assertSame('cancelled', EmployeeRequest::latest('id')->first()->status);
    }

    public function test_briefing_can_be_acknowledged(): void
    {
        $data = ['title_kz' => 'b', 'content_ru' => 'c', 'content_kz' => 'd'];
        $briefing = Briefing::create(['title_ru' => 'Пожар', 'valid_days' => 30] + $data);
        $hidden = Briefing::create(['title_ru' => 'Скрытый', 'is_active' => false] + $data);
        $this->signIn('worker');
        $this->get('/cabinet')->assertSee('Не пройдено инструктажей: 1');
        $this->get('/cabinet/briefings')->assertSee('Пожар')->assertDontSee('Скрытый');
        $this->post("/cabinet/briefings/$briefing->id")->assertRedirect('/cabinet/briefings');
        $this->post("/cabinet/briefings/$hidden->id")->assertNotFound();
        $this->assertDatabaseHas('briefing_completions', ['briefing_id' => $briefing->id, 'user_id' => $this->worker->id]);
        $this->get('/cabinet/briefings')->assertSee('Действует до 09.01.2027')->assertDontSee('Ознакомлен');
    }

    public function test_every_text_has_both_languages(): void
    {
        [$ru, $kk] = [require resource_path('cabinet/ru/t.php'), require resource_path('cabinet/kk/t.php')];
        $this->assertSame(array_keys($ru), array_keys($kk));
        foreach (glob(resource_path('views/cabinet/*.blade.php')) as $view) {
            preg_match_all('/\$t\(\'([a-z_]+[a-z])\'[,)]/', file_get_contents($view), $m);
            foreach ($m[1] as $key) {
                $this->assertArrayHasKey($key, $ru, basename($view));
            }
        }
    }
}
