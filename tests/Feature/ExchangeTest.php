<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ContactChange;
use App\Models\EmployeeRequest;
use App\Models\ExchangeRecord;
use App\Models\ShiftCheckIn;
use App\Models\User;
use App\Support\Integrations\ErpExchange;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class ExchangeTest extends TestCase
{
    use RefreshDatabase;

    private User $worker;
    private User $boss;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-02-10 12:00');
        config(['services.erp' => ['url' => 'https://erp.test/api/', 'token' => 'secret-token', 'since' => '2027-02-01']]);
        $this->worker = $this->user('100');
        $this->boss = $this->user('200');
    }

    private function user(?string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id, 'name' => "Имя $number",
            'email' => uniqid() . '@mmg.kz', 'phone' => '7700' . random_int(1000000, 9999999), 'employee_number' => $number, 'password' => 'secret123',
        ]);
    }

    private function request(array $data = []): EmployeeRequest
    {
        return EmployeeRequest::create($data + [
            'user_id' => $this->worker->id, 'type' => 'vacation', 'start_date' => '2027-03-01', 'end_date' => '2027-03-14',
            'status' => 'pending', 'client_key' => uniqid('', true),
        ]);
    }

    private function exchange(): int
    {
        return app(ErpExchange::class)->run();
    }

    /** @return string[] */
    private function sentKeys(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0]->header('Idempotency-Key')[0])->all();
    }

    public function test_nothing_is_sent_until_the_system_is_connected(): void
    {
        Http::fake();
        $this->request();
        foreach ([['url' => null], ['since' => null], ['url' => 'http://erp.test']] as $change) {
            config(['services.erp' => $change + ['url' => 'https://erp.test', 'token' => 't', 'since' => '2027-02-01']]);
            $this->assertSame(0, $this->exchange());
        }
        $this->artisan('exchange:run')->expectsOutput('ERP не подключена')->assertSuccessful();
        Http::assertNothingSent();
        $this->assertDatabaseCount('exchange_records', 0);
    }

    public function test_it_sends_each_record_once(): void
    {
        Http::fake(['*' => Http::response([], 201)]);
        $request = $this->request(['status' => 'approved', 'decided_by' => $this->boss->id, 'decided_at' => now()]);
        $old = $this->request();
        EmployeeRequest::whereKey($old->id)->update(['created_at' => '2027-01-31 10:00']);
        $checkIn = ShiftCheckIn::create(['user_id' => $this->worker->id, 'date' => '2027-02-10', 'checked_in_at' => now(), 'is_planned' => true]);
        $contact = ContactChange::create(['user_id' => $this->worker->id, 'phone' => '77001112233', 'status' => 'approved', 'decided_at' => now()]);
        ContactChange::create(['user_id' => $this->boss->id, 'phone' => '77001112244', 'status' => 'rejected', 'decided_at' => now()]);

        $this->assertSame(4, $this->exchange());
        $this->assertSame(0, $this->exchange());
        $this->assertSame(["request-$request->id", "request_result-$request->id", "check_in-$checkIn->id", "contacts-$contact->id"], $this->sentKeys());
        Http::assertSent(fn (Request $r) => $r->url() === 'https://erp.test/api/request' && $r->hasHeader('Authorization', 'Bearer secret-token')
            && $r['employee_number'] === '100' && $r['start_date'] === '2027-03-01');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://erp.test/api/request_result' && $r['decided_by'] === '200' && $r['status'] === 'approved');
        // Повтор не вернёт прежний номер: уходит действующий
        Http::assertSent(fn (Request $r) => $r->url() === 'https://erp.test/api/contacts' && $r['phone'] === $this->worker->phone && ! isset($r['email']));
        $this->assertSame(4, ExchangeRecord::where('status', 'sent')->whereNotNull('sent_at')->count());
    }

    public function test_it_repeats_after_a_failure_and_then_waits_for_a_person(): void
    {
        $isDown = true;
        Http::fake(function () use (&$isDown) {
            return $isDown ? throw new ConnectionException('https://erp.test') : Http::response();
        });
        $this->request();
        $second = $this->request(['start_date' => '2027-04-01', 'end_date' => '2027-04-02']);
        $this->exchange();
        // Вторая запись не тратит попытку, пока система недоступна
        $this->assertSame([1, 0], ExchangeRecord::orderBy('id')->pluck('attempts')->all());
        $this->assertSame('Нет связи с системой', ExchangeRecord::first()->error);

        ExchangeRecord::where('subject_id', $second->id)->delete();
        $second->delete();
        foreach (ErpExchange::PAUSES as $minutes) {
            $this->travel($minutes)->minutes();
            $this->exchange();
        }
        $record = ExchangeRecord::sole();
        $this->assertSame(['failed', 8, null], [$record->status, $record->attempts, $record->next_attempt_at]);
        $isDown = false;
        $this->travel(5)->days();
        $this->assertSame(0, $this->exchange());

        $it = $this->admin('it');
        $this->actingAs($it)->get('/admin/exchange_log?status=failed')->assertOk()->assertSee('Нет связи с системой')->assertSee('Отправить все ошибки');
        $this->actingAs($it)->post('/admin/exchange_log/retry')->assertSessionHas('message', 'Вернули в очередь: 1');
        $this->assertSame(1, AuditLog::where('action', 'exchange_retry')->count());
        $this->assertSame(1, $this->exchange());
        $this->assertNull($record->fresh()->error);
        // Переданное второй раз не отправить
        $this->actingAs($it)->post('/admin/exchange_log/retry', ['id' => $record->id])->assertSessionHasErrors();
    }

    public function test_one_bad_record_does_not_stop_the_others(): void
    {
        $bad = $this->request(['status' => 'rejected', 'decided_by' => $this->boss->id, 'decided_at' => now()]);
        $good = $this->request(['user_id' => $this->boss->id]);
        $noNumber = $this->request(['user_id' => $this->user(null)->id]);
        Http::fake(fn (Request $r) => $r['id'] === $bad->id ? Http::response(['message' => 'Нет такого сотрудника'], 422) : Http::response());

        $this->assertSame(1, $this->exchange());
        $error = fn (string $kind, int $id) => ExchangeRecord::where('kind', $kind)->where('subject_id', $id)->value('error');
        $this->assertSame('Код 422: Нет такого сотрудника', $error('request', $bad->id));
        $this->assertSame('У сотрудника нет табельного номера', $error('request', $noNumber->id));
        $this->assertNull($error('request', $good->id));
        // Решение не уходит раньше заявки
        $this->assertSame('Ждёт, пока уйдёт сама заявка', $error('request_result', $bad->id));
        $this->assertNotContains("request_result-$bad->id", $this->sentKeys());
    }

    public function test_a_second_run_does_not_send_at_the_same_time(): void
    {
        Http::fake();
        $this->request();
        $lock = Cache::lock('erp-exchange', 60);
        $this->assertTrue($lock->get());
        $this->assertSame(0, $this->exchange());
        Http::assertNothingSent();
        $lock->release();
        $this->assertSame(1, $this->exchange());
    }

    public function test_only_the_it_service_sees_the_journal(): void
    {
        config(['services.erp.url' => null]);
        $this->actingAs($this->admin('it'))->get('/admin/exchange_log')->assertOk()->assertSee('ERP не подключена')->assertSee('Записей нет');
        $hr = $this->user('300', 'hr');
        $hr->role->permissions()->attach(Permission::firstOrCreate(['key' => 'browse_admin'])->id);
        $this->actingAs($hr)->get('/admin/exchange_log')->assertForbidden();
        $this->actingAs($hr)->post('/admin/exchange_log/retry')->assertForbidden();
    }

    private function admin(string $role): User
    {
        $user = $this->user('900', $role);
        foreach (['browse_admin', 'browse_exchange_log'] as $key) {
            $user->role->permissions()->syncWithoutDetaching([Permission::firstOrCreate(['key' => $key])->id]);
        }

        return $user;
    }
}
