<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Terminal;
use App\Models\TerminalEvent;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\WorkDay;
use App\Support\QrCode;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class TerminalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private UserDevice $device;
    private string $phone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 09:00');
        $this->user = $this->user('100');
        $this->device = $this->device();
        $this->phone = sodium_crypto_sign_keypair();
        foreach (['2026-12-10', '2026-12-11'] as $date) {
            WorkDay::create(['user_id' => $this->user->id, 'date' => $date, 'type' => 'day', 'starts_at' => '08:00', 'ends_at' => '20:00']);
        }
    }

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => "Имя $number", 'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
        ]);
    }

    private function device(): UserDevice
    {
        return UserDevice::create(['id' => (string) Str::uuid(), 'user_id' => $this->user->id, 'secret_hash' => 'x', 'pin_hash' => 'x']);
    }

    private function encode(string $value): string
    {
        return sodium_bin2base64($value, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    private function terminal(string $type): string
    {
        $code = Terminal::create(['name' => $type, 'type' => $type])->newCode();

        return $this->postJson('/api/terminal/activate', ['code' => $code])->assertOk()->json('token');
    }

    private function codes()
    {
        auth()->forgetGuards();

        return $this->withToken($this->device->issueToken($this->user))->postJson('/api/qr-codes', [
            'device_key' => $this->encode(sodium_crypto_sign_publickey($this->phone)),
        ]);
    }

    private function show(string $issued, ?int $time = null): string
    {
        $code = $issued . '.' . ($time ?? now()->getTimestamp());

        return $code . '.' . $this->encode(sodium_crypto_sign_detached($code, sodium_crypto_sign_secretkey($this->phone)));
    }

    private function event(string $issued, array $data = []): array
    {
        return $data + ['id' => (string) Str::uuid(), 'code' => $this->show($issued), 'scanned_at' => now()->getTimestamp(), 'is_offline' => false];
    }

    private function send(string $token, array ...$events)
    {
        return $this->withToken($token)->postJson('/api/terminal/events', ['events' => $events]);
    }

    private function scan(string $token, array $event): string
    {
        return $this->send($token, $event)->assertOk()->json('data.0.result');
    }

    public function test_activation_code_works_once_and_not_for_long(): void
    {
        $terminal = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        $code = $terminal->newCode();
        $token = $this->postJson('/api/terminal/activate', ['code' => ' ' . strtolower($code)])->assertOk()
            ->assertJsonPath('terminal', ['id' => $terminal->id, 'name' => 'КПП-1', 'type' => 'gate'])->json('token');
        $this->postJson('/api/terminal/activate', ['code' => $code])->assertStatus(400);

        // Прежний планшет работает, пока новый код не введён
        $new = $terminal->fresh()->newCode();
        $this->withToken($token)->getJson('/api/terminal/sync')->assertOk();
        $this->postJson('/api/terminal/activate', ['code' => $new])->assertOk();
        $this->withToken($token)->getJson('/api/terminal/sync')->assertUnauthorized();

        $late = $terminal->fresh()->newCode();
        $this->travel(16)->minutes();
        $this->postJson('/api/terminal/activate', ['code' => $late])->assertStatus(400);

        foreach (range(1, 6) as $i) {
            $last = $this->postJson('/api/terminal/activate', ['code' => "WRONG$i"]);
        }
        $last->assertTooManyRequests();

        $log = AuditLog::all()->toJson();
        $this->assertStringContainsString('terminal_activated', $log);
        foreach ([$terminal->fresh()->token_hash, $code, $new] as $secret) {
            $this->assertStringNotContainsString($secret, $log);
        }
    }

    public function test_terminals_and_employees_cannot_replace_each_other(): void
    {
        $terminal = $this->terminal('gate');
        $this->getJson('/api/terminal/sync')->assertUnauthorized();
        $this->withToken($this->device->issueToken($this->user))->getJson('/api/terminal/sync')->assertUnauthorized();
        $this->postJson('/api/terminal/events', ['events' => []])->assertUnauthorized();
        auth()->forgetGuards();
        foreach (['/api/user/profile', '/api/requests', '/api/work-schedule?month=2026-12'] as $url) {
            $this->withToken($terminal)->getJson($url)->assertUnauthorized();
        }
        $this->withToken($terminal)->postJson('/api/qr-codes')->assertUnauthorized();
    }

    public function test_gate_accepts_a_pass_and_nothing_else(): void
    {
        $codes = $this->codes()->json('data');
        $gate = $this->terminal('gate');

        $this->send($gate, $this->event($codes['pass']['code'], ['direction' => 'in']))
            ->assertJsonPath('data.0.result', 'accepted')->assertJsonPath('data.0.user_id', $this->user->id);
        // Проходить можно много раз за смену
        $this->assertSame('accepted', $this->scan($gate, $this->event($codes['pass']['code'], ['direction' => 'out'])));
        $this->assertSame('wrong_kind', $this->scan($gate, $this->event($codes['meals'][0]['code'])));
        $this->assertSame('invalid', $this->scan($gate, $this->event($codes['pass']['code'], ['code' => 'P1.1.2.3'])));
        $old = $this->show($codes['pass']['code'], now()->getTimestamp() - 61);
        $this->assertSame('invalid', $this->scan($gate, $this->event($codes['pass']['code'], ['code' => $old])));
        $this->assertDatabaseHas('terminal_events', ['direction' => 'out', 'result' => 'accepted', 'user_id' => $this->user->id]);
        $this->assertStringNotContainsString('TerminalEvent', AuditLog::all()->toJson());
    }

    public function test_one_meal_for_a_shift_on_all_terminals(): void
    {
        $meals = $this->codes()->assertJsonPath('data.meals.0.is_used', false)->json('data.meals');
        $first = $this->terminal('canteen');
        $second = $this->terminal('canteen');

        $this->assertSame('accepted', $this->scan($first, $this->event($meals[0]['code'])));
        $this->assertSame('meal_used', $this->scan($second, $this->event($meals[0]['code'])));
        $this->assertSame('invalid', $this->scan($first, $this->event($meals[1]['code'])), 'Завтрашний талон');
        $this->assertSame('wrong_kind', $this->scan($first, $this->event($this->codes()->json('data.pass.code'))));

        // Сдвиг начала смены не даёт второй обед
        WorkDay::where('date', '2026-12-10')->orWhereDate('date', '2026-12-10')->update(['starts_at' => '07:00']);
        $moved = $this->codes()->assertJsonPath('data.meals.0.is_used', true)->json('data.meals.0.code');
        $this->assertNotSame($meals[0]['code'], $moved);
        $this->assertSame('meal_used', $this->scan($first, $this->event($moved)));

        $this->withToken($second)->getJson('/api/terminal/sync')->assertJsonPath('data.used_meals', ["{$this->user->id}:2026-12-10"]);
        $this->travelTo('2026-12-11 12:00');
        $this->assertSame('accepted', $this->scan($second, $this->event($meals[1]['code'])));
    }

    public function test_night_shift_is_one_shift(): void
    {
        WorkDay::query()->delete();
        WorkDay::create(['user_id' => $this->user->id, 'date' => '2026-12-10', 'type' => 'night', 'starts_at' => '20:00', 'ends_at' => '08:00']);
        $meal = $this->codes()->json('data.meals.0.code');
        $canteen = $this->terminal('canteen');
        $this->travelTo('2026-12-10 23:00');
        $this->assertSame('accepted', $this->scan($canteen, $this->event($meal)));
        $this->travelTo('2026-12-11 02:00');
        $this->assertSame('meal_used', $this->scan($canteen, $this->event($meal)));
    }

    public function test_demo_ticket_gives_no_meal(): void
    {
        WorkDay::query()->update(['is_demo' => true]);
        $canteen = $this->terminal('canteen');
        $this->assertSame('demo', $this->scan($canteen, $this->event($this->codes()->json('data.meals.0.code'))));
        $this->assertDatabaseMissing('terminal_events', ['result' => 'accepted']);
    }

    public function test_offline_queue_can_be_sent_twice(): void
    {
        $codes = $this->codes()->json('data');
        $canteen = $this->terminal('canteen');
        $other = $this->terminal('canteen');
        $offline = $this->event($codes['meals'][0]['code'], ['is_offline' => true]);
        $again = $this->event($codes['meals'][0]['code'], ['is_offline' => true]);

        // Связь появилась через два дня, когда сами коды уже не действуют
        $this->travel(2)->days();
        $expected = ['accepted', 'meal_used'];
        foreach (range(1, 2) as $attempt) {
            $this->assertSame($expected, array_column($this->send($canteen, $offline, $again)->assertOk()->json('data'), 'result'));
        }
        $this->assertDatabaseCount('terminal_events', 2);
        // Такой же номер события другого планшета — это другое событие
        $this->assertSame('meal_used', $this->scan($other, $offline));

        $future = now()->addHour()->getTimestamp();
        $this->assertSame('invalid', $this->scan($canteen, $this->event($codes['pass']['code'], [
            'code' => $this->show($codes['pass']['code'], $future), 'scanned_at' => $future,
        ])));
    }

    public function test_events_are_validated(): void
    {
        $gate = $this->terminal('gate');
        $good = $this->event('x');
        foreach ([['id' => '1'], ['scanned_at' => 'x'], ['is_offline' => null], ['direction' => 'up'], ['code' => str_repeat('a', 401)], ['code' => ['x']]] as $bad) {
            $this->send($gate, $bad + $good)->assertUnprocessable();
        }
        $this->send($gate)->assertUnprocessable();
        $this->send($gate, ...array_fill(0, 101, $good))->assertUnprocessable();
        $this->assertDatabaseCount('terminal_events', 0);
    }

    public function test_blocked_employee_and_lost_phone(): void
    {
        $pass = $this->codes()->json('data.pass.code');
        $gate = $this->terminal('gate');
        $before = $this->event($pass, ['is_offline' => true]);
        $this->travel(5)->minutes();

        $this->user->forceFill(['pass_blocked_at' => now()])->save();
        $this->assertSame('blocked', $this->scan($gate, $this->event($pass)));
        $this->assertSame('accepted', $this->scan($gate, $before), 'Проход до блокировки');
        $this->withToken($gate)->getJson('/api/terminal/sync')->assertJsonPath('data.employees', []);
        $this->codes()->assertForbidden()->assertJsonPath('message', 'PASS_BLOCKED');
        $this->user->forceFill(['pass_blocked_at' => null])->save();
        $this->assertSame('accepted', $this->scan($gate, $this->event($pass)));

        $this->device->fresh()->revoke();
        $this->assertSame('revoked', $this->scan($gate, $this->event($pass)));
        $key = $this->encode(sodium_crypto_sign_publickey($this->phone));
        $this->withToken($gate)->getJson('/api/terminal/sync')->assertJsonPath('data.revoked_keys', [$key]);

        // Новый телефон работает, найденный старый — только после новой активации
        $old = $this->phone;
        $this->phone = sodium_crypto_sign_keypair();
        $this->device = $this->device();
        $this->assertSame('accepted', $this->scan($gate, $this->event($this->codes()->json('data.pass.code'))));
        $this->phone = $old;
        $this->assertSame('revoked', $this->scan($gate, $this->event($pass)));
        $this->device = $this->device();
        $this->codes()->assertOk();
        $this->assertSame('accepted', $this->scan($gate, $this->event($pass)));
    }

    public function test_deleted_employee_is_refused_and_stays_in_the_log(): void
    {
        $pass = $this->codes()->json('data.pass.code');
        $gate = $this->terminal('gate');
        $this->assertSame('accepted', $this->scan($gate, $this->event($pass)));
        $id = $this->user->id;
        $this->user->delete();
        $this->assertSame('unknown_employee', $this->scan($gate, $this->event($pass)));
        $this->assertSame(2, TerminalEvent::where('user_id', $id)->count());
    }

    public function test_sync_is_enough_to_check_codes_and_is_not_repeated(): void
    {
        $pass = $this->codes()->json('data.pass.code');
        $gate = $this->terminal('gate');
        $response = $this->withToken($gate)->getJson('/api/terminal/sync')->assertOk();
        $data = $response->json('data');
        $this->assertSame([['id' => $this->user->id, 'name' => 'Имя 100', 'employee_number' => '100']], $data['employees']);
        $this->assertSame($this->user->id, QrCode::verify($this->show($pass), $data['public_key'], now()->getTimestamp())['user_id']);

        $etag = ['If-None-Match' => $response->headers->get('ETag')];
        $this->withToken($gate)->getJson('/api/terminal/sync', $etag)->assertStatus(304);
        $this->user('200');
        $this->withToken($gate)->getJson('/api/terminal/sync', $etag)->assertOk();
    }

    public function test_it_service_manages_terminals(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        // ИТ-служба получает права администратора
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
        $pass = $this->codes()->json('data.pass.code');
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $it = $this->user('it', 'it');
        $hr = $this->user('hr', 'hr');

        $this->actingAs($hr)->get('/admin/terminals')->assertForbidden();
        $this->post('/admin/terminals', ['name' => 'x', 'type' => 'gate'])->assertForbidden();
        $this->post('/admin/terminals/pass', ['employee_number' => '100', 'action' => 'block'])->assertForbidden();
        $item = new MenuItem(['route' => 'admin.terminals', 'url' => '']);
        $this->assertFalse($hr->can('browse', $item));
        $this->assertTrue($it->can('browse', $item));

        $this->actingAs($it)->post('/admin/terminals', ['name' => 'x', 'type' => 'medical'])->assertSessionHasErrors('type');
        $this->post('/admin/terminals', ['name' => '<b>КПП</b>', 'type' => 'gate'])->assertRedirect('/admin/terminals');
        $code = session('terminal_code')['code'];
        $this->get('/admin/terminals')->assertSee($code)->assertSee('<b>КПП</b>')->assertDontSee('<b>КПП</b>', false);
        $this->get('/admin/terminals')->assertDontSee($code);

        $token = $this->postJson('/api/terminal/activate', ['code' => $code])->json('token');
        $this->scan($token, $this->event($pass, ['direction' => 'in']));
        $this->actingAs($it)->get('/admin/terminals')->assertSee('Имя 100')->assertSee('Вход');
        $this->get('/admin/terminals?problems=1')->assertDontSee('Имя 100');

        $terminal = Terminal::firstOrFail();
        $this->post("/admin/terminals/{$terminal->id}/toggle")->assertSessionHasNoErrors();
        $this->withToken($token)->getJson('/api/terminal/sync')->assertUnauthorized();
        $this->post("/admin/terminals/{$terminal->id}/code")->assertSessionHasErrors();
        $this->post("/admin/terminals/{$terminal->id}/toggle");
        $this->withToken($token)->getJson('/api/terminal/sync')->assertUnauthorized();

        $this->post('/admin/terminals/pass', ['employee_number' => 'нет', 'action' => 'block'])->assertSessionHasErrors('employee_number');
        $this->post('/admin/terminals/pass', ['employee_number' => '100', 'action' => 'block'])->assertSessionHasNoErrors();
        $this->assertNotNull($this->user->fresh()->pass_blocked_at);
        $this->get('/admin/terminals')->assertSee('Заблокированные');
        $this->post('/admin/terminals/pass', ['employee_number' => '100', 'action' => 'unblock']);
        $this->assertNull($this->user->fresh()->pass_blocked_at);
        $this->post('/admin/terminals/pass', ['employee_number' => '100', 'action' => 'lost']);
        $this->assertDatabaseCount('user_devices', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('revoked_qr_keys', 1);
    }
}
