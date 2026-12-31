<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Briefing;
use App\Models\BriefingCompletion;
use App\Models\MedicalExam;
use App\Models\ScannerGrant;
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

    /** Сотрудник, вошедший по SMS на своём телефоне: [сотрудник, токен] */
    private function guard(string $number = '500'): array
    {
        $guard = $this->user($number);
        $device = UserDevice::create(['id' => (string) Str::uuid(), 'user_id' => $guard->id, 'secret_hash' => 'x', 'pin_hash' => 'x']);

        return [$guard, $device->issueToken($guard)];
    }

    private function allowScan(Terminal $place, User $guard, $endsAt = null): ScannerGrant
    {
        return ScannerGrant::create(['terminal_id' => $place->id, 'user_id' => $guard->id, 'starts_at' => now(), 'ends_at' => $endsAt]);
    }

    private function phoneScan(Terminal $place, string $token, array $event)
    {
        auth()->forgetGuards();

        return $this->withToken($token)->postJson("/api/scanner/{$place->id}/events", ['events' => [$event]]);
    }

    private function phoneGet(string $token, string $path = '', array $headers = [])
    {
        auth()->forgetGuards();

        return $this->withToken($token)->getJson("/api/scanner$path", $headers);
    }

    public function test_only_an_employee_with_access_can_scan(): void
    {
        $this->getJson('/api/scanner')->assertUnauthorized();
        $gate = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        $other = Terminal::create(['name' => 'КПП-2', 'type' => 'gate']);
        $pass = $this->codes()->json('data.pass.code');
        [$guard, $token] = $this->guard();
        $denied = fn (Terminal $place) => [
            $this->phoneGet($token, "/{$place->id}/sync")->assertForbidden()->assertJsonPath('message', 'SCANNER_ACCESS_REQUIRED'),
            $this->phoneScan($place, $token, $this->event($pass))->assertForbidden(),
        ];

        $this->phoneGet($token)->assertOk()->assertExactJson(['data' => []]);
        $denied($gate);

        $this->allowScan($gate, $guard);
        $this->phoneGet($token)->assertExactJson(['data' => [['id' => $gate->id, 'name' => 'КПП-1', 'type' => 'gate', 'expires_at' => null]]]);
        $denied($other);
        $this->phoneGet($token, '/999/sync')->assertForbidden();
        $this->phoneScan($gate, $token, $this->event($pass, ['direction' => 'in']))
            ->assertOk()->assertJsonPath('data.0.result', 'accepted')->assertJsonPath('data.0.user_id', $this->user->id);
        $this->assertDatabaseHas('terminal_events', ['terminal_id' => $gate->id, 'scanned_by' => $guard->id, 'user_id' => $this->user->id]);
        $this->assertNull($gate->fresh()->last_seen_at, 'Это связь планшета, а не телефона');

        // Вход по почте, без SMS
        $weak = $guard->createToken('auth')->plainTextToken;
        $this->phoneGet($weak)->assertExactJson(['data' => []]);
        $this->phoneGet($weak, "/{$gate->id}/sync")->assertForbidden()->assertJsonPath('message', 'EMPLOYEE_LOGIN_REQUIRED');
        $this->phoneScan($gate, $weak, $this->event($pass))->assertForbidden();
        // Токен планшета к сканеру сотрудника не подходит
        $this->phoneGet($this->terminal('gate'), "/{$gate->id}/sync")->assertUnauthorized();
    }

    public function test_scanner_sync_has_the_limits_and_is_not_repeated(): void
    {
        $gate = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        [$guard, $token] = $this->guard();
        $this->allowScan($gate, $guard, now()->addDay());
        $response = $this->phoneGet($token, "/{$gate->id}/sync")->assertOk()
            ->assertJsonPath('data.scanner', ['user_id' => $guard->id, 'expires_at' => now()->addDay()->getTimestamp(), 'offline_hours' => 24])
            ->assertJsonPath('data.public_key', QrCode::publicKey())->assertJsonCount(2, 'data.employees');
        $etag = ['If-None-Match' => $response->headers->get('ETag')];
        $this->travel(1)->hours();
        $this->phoneGet($token, "/{$gate->id}/sync", $etag)->assertStatus(304);
        $this->travel(23)->hours();
        $this->phoneGet($token, "/{$gate->id}/sync", $etag)->assertForbidden();
        $this->phoneGet($token)->assertExactJson(['data' => []]);
        $this->assertArrayNotHasKey('scanner', $this->withToken($this->terminal('gate'))->getJson('/api/terminal/sync')->json('data'));
    }

    public function test_queue_collected_before_access_ended_is_kept(): void
    {
        $gate = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        $pass = $this->codes()->json('data.pass.code');
        [$guard, $token] = $this->guard();
        $early = $this->event($pass, ['is_offline' => true]);
        $this->travel(1)->minutes();
        $grant = $this->allowScan($gate, $guard);
        $during = $this->event($pass, ['is_offline' => true]);
        $this->travel(5)->minutes();
        $grant->update(['ends_at' => now()]);
        $this->travel(5)->minutes();

        $result = fn (array $event) => $this->phoneScan($gate, $token, $event)->assertOk()->json('data.0.result');
        $this->assertSame('accepted', $result($during));
        $this->assertSame('no_access', $result($early));
        $this->assertSame('no_access', $result($this->event($pass)));
        $this->assertSame('no_access', $result($this->event($pass, ['is_offline' => true])));
        // Со связью время сканирования в прошлом не помогает
        $this->assertSame('no_access', $result(['id' => (string) Str::uuid(), 'is_offline' => false] + $during));

        $this->travel(ScannerGrant::QUEUE_DAYS)->days();
        $this->phoneScan($gate, $token, $during)->assertForbidden();
    }

    public function test_blocked_scanner_blocked_place_and_lost_phone(): void
    {
        $gate = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        $pass = $this->codes()->json('data.pass.code');
        [$guard, $token] = $this->guard();
        $this->allowScan($gate, $guard);
        foreach ([[$guard, 'pass_blocked_at'], [$gate, 'blocked_at']] as [$model, $field]) {
            $model->forceFill([$field => now()])->save();
            $this->phoneGet($token)->assertExactJson(['data' => []]);
            $this->phoneGet($token, "/{$gate->id}/sync")->assertForbidden();
            $this->phoneScan($gate, $token, $this->event($pass))->assertJsonPath('data.0.result', 'no_access');
            $model->forceFill([$field => null])->save();
            $this->phoneScan($gate, $token, $this->event($pass))->assertJsonPath('data.0.result', 'accepted');
        }
        UserDevice::where('user_id', $guard->id)->firstOrFail()->revoke();
        $this->phoneGet($token, "/{$gate->id}/sync")->assertUnauthorized();
    }

    public function test_own_code_and_one_meal_with_a_tablet(): void
    {
        $canteen = Terminal::create(['name' => 'Столовая', 'type' => 'canteen']);
        $meal = $this->codes()->json('data.meals.0.code');
        $own = $this->device->issueToken($this->user);
        $this->allowScan($canteen, $this->user);
        $this->phoneScan($canteen, $own, $this->event($meal))->assertJsonPath('data.0.result', 'own_code');

        [$guard, $token] = $this->guard();
        $this->allowScan($canteen, $guard);
        $this->phoneScan($canteen, $token, $this->event($meal))->assertJsonPath('data.0.result', 'accepted');
        $this->assertSame('meal_used', $this->scan($this->terminal('canteen'), $this->event($meal)));
        $this->phoneGet($token, "/{$canteen->id}/sync")->assertJsonPath('data.used_meals', ["{$this->user->id}:2026-12-10"]);
    }

    public function test_it_service_grants_and_ends_scanner_access(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
        $gate = Terminal::create(['name' => 'КПП-1', 'type' => 'gate']);
        $pass = $this->codes()->json('data.pass.code');
        [$guard, $token] = $this->guard();
        $this->phoneGet($token)->assertExactJson(['data' => []]);
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $form = ['scanner_number' => '500', 'terminal_id' => $gate->id];

        $this->actingAs($this->user('hr', 'hr'))->post('/admin/terminals/scanners', $form)->assertForbidden();
        $this->actingAs($this->user('it', 'it'));
        $this->get('/admin/terminals')->assertOk()->assertSee('Доступ пока никому не выдан');
        foreach ([['scanner_number' => 'нет'], ['terminal_id' => 99], ['until' => '2026-12-09'], ['until' => 'x']] as $bad) {
            $this->post('/admin/terminals/scanners', $bad + $form)->assertSessionHasErrors(array_key_first($bad));
        }
        $this->assertDatabaseCount('scanner_grants', 0);

        $this->post('/admin/terminals/scanners', $form + ['until' => '2026-12-10'])->assertSessionHasNoErrors();
        $grant = ScannerGrant::firstOrFail();
        $this->assertSame('2026-12-11 00:00:00', $grant->ends_at->toDateTimeString());
        $this->get('/admin/terminals')->assertSee('Имя 500')->assertSee('по 10.12.2026');
        // Повторная выдача меняет срок, а не создаёт второй доступ
        $this->post('/admin/terminals/scanners', $form);
        $this->assertDatabaseCount('scanner_grants', 1);
        $this->get('/admin/terminals')->assertSee('без срока');

        TerminalEvent::create(['terminal_id' => $gate->id, 'event_id' => (string) Str::uuid(), 'user_id' => $this->user->id,
            'scanned_by' => $guard->id, 'result' => 'accepted', 'is_offline' => false, 'scanned_at' => now()]);
        $this->travel(1)->minutes();
        $this->post("/admin/terminals/scanners/{$grant->id}/end")->assertSessionHasNoErrors();
        $endedAt = $grant->fresh()->ends_at;
        $this->travel(1)->minutes();
        $this->post("/admin/terminals/scanners/{$grant->id}/end");
        $this->assertEquals($endedAt, $grant->fresh()->ends_at);
        $this->get('/admin/terminals')->assertSee('Доступ пока никому не выдан')->assertSee('Имя 500');
        $this->assertStringContainsString("ScannerGrant:{$grant->id}", AuditLog::all()->toJson());

        $this->actingAs(User::where('employee_number', 'hr')->first())->post("/admin/terminals/scanners/{$grant->id}/end")->assertForbidden();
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

        $this->actingAs($it)->post('/admin/terminals', ['name' => 'x', 'type' => 'other'])->assertSessionHasErrors('type');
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

    private function examine(string $medic, string $pass, string $decision = 'allowed', array $data = []): string
    {
        return $this->scan($medic, $this->event($pass, $data + ['decision' => $decision]));
    }

    public function test_medical_check_gives_clearance_for_the_shift(): void
    {
        $pass = $this->codes()->assertJsonPath('data.clearance', null)->json('data.pass.code');
        $gate = $this->terminal('gate');
        $medic = $this->terminal('medical');
        $enter = fn (string $direction = 'in') => $this->send($gate, $this->event($pass, ['direction' => $direction]))->json('data.0');

        $this->assertSame(['accepted', 'none'], [$enter()['result'], $enter()['clearance']]);
        $this->assertArrayNotHasKey('clearance', $enter('out'));

        // Решение врач нажал через пять минут после сканирования
        $shown = $this->event($pass, ['decision' => 'denied']);
        $this->travel(5)->minutes();
        $this->assertSame('accepted', $this->scan($medic, $shown));
        $this->assertSame('denied', $enter()['clearance']);
        $this->travel(5)->minutes();
        $checkedAt = now()->getTimestamp();
        $this->assertSame('accepted', $this->examine($medic, $pass));
        $this->assertSame('allowed', $enter()['clearance']);
        // Повтор старого события ничего не меняет
        $this->scan($medic, $shown);
        $this->assertSame('allowed', $enter()['clearance']);

        $expected = ['decision' => 'allowed', 'checked_at' => $checkedAt, 'until' => $checkedAt + 14 * 3600];
        $this->codes()->assertJsonPath('data.clearance', $expected);
        $this->withToken($gate)->getJson('/api/terminal/sync')->assertJsonPath('data.clearance_rule', 'warn')
            ->assertJsonPath('data.clearances', [['user_id' => $this->user->id] + $expected]);
        foreach (['canteen', 'medical'] as $type) {
            $this->withToken($this->terminal($type))->getJson('/api/terminal/sync')
                ->assertJsonPath('data.clearance_rule', 'off')->assertJsonPath('data.clearances', []);
        }

        $this->travel(14)->hours();
        $this->assertSame('none', $enter()['clearance']);
        $this->codes()->assertJsonPath('data.clearance', null);
    }

    public function test_medical_check_needs_a_good_pass_and_a_decision(): void
    {
        $codes = $this->codes()->json('data');
        $medic = $this->terminal('medical');
        foreach ([[], ['decision' => null], ['decision' => 'maybe']] as $bad) {
            $this->send($medic, $this->event($codes['pass']['code'], $bad))->assertUnprocessable();
        }
        $this->assertSame('wrong_kind', $this->examine($medic, $codes['meals'][0]['code']));
        $this->user->forceFill(['pass_blocked_at' => now()])->save();
        $this->assertSame('blocked', $this->examine($medic, $codes['pass']['code']));
        $this->user->forceFill(['pass_blocked_at' => null])->save();
        $this->codes()->assertJsonPath('data.clearance', null);

        // На КПП решение не принимается
        $this->scan($this->terminal('gate'), $this->event($codes['pass']['code'], ['decision' => 'allowed']));
        $this->assertDatabaseMissing('terminal_events', ['result' => 'accepted', 'decision' => 'allowed']);
        $this->codes()->assertJsonPath('data.clearance', null);
    }

    public function test_medic_scans_with_a_phone_but_not_own_code(): void
    {
        $point = Terminal::create(['name' => 'Медпункт', 'type' => 'medical']);
        $pass = $this->codes()->json('data.pass.code');
        $own = $this->device->issueToken($this->user);
        $this->allowScan($point, $this->user);
        $this->phoneScan($point, $own, $this->event($pass, ['decision' => 'allowed']))->assertJsonPath('data.0.result', 'own_code');
        [$medic, $token] = $this->guard();
        $this->phoneScan($point, $token, $this->event($pass, ['decision' => 'allowed']))->assertForbidden();
        $this->codes()->assertJsonPath('data.clearance', null);

        $this->allowScan($point, $medic);
        $this->phoneScan($point, $token, $this->event($pass, ['decision' => 'allowed']))->assertJsonPath('data.0.result', 'accepted');
        $this->codes()->assertJsonPath('data.clearance.decision', 'allowed');
    }

    public function test_gate_can_require_clearance(): void
    {
        $pass = $this->codes()->json('data.pass.code');
        $gate = $this->terminal('gate');
        $medic = $this->terminal('medical');
        $place = Terminal::where('type', 'gate')->firstOrFail();
        $enter = fn (array $data = []) => $this->send($gate, $this->event($pass, $data + ['direction' => 'in']))->json('data.0');

        $place->update(['clearance_rule' => 'require']);
        $this->assertSame(['no_clearance', 'none'], [$enter()['result'], $enter()['clearance']]);
        $this->assertSame('accepted', $enter(['direction' => 'out'])['result']);
        $this->travel(1)->minutes();
        $this->examine($medic, $pass, 'denied');
        $this->assertSame(['no_clearance', 'denied'], [$enter()['result'], $enter()['clearance']]);
        $this->travel(1)->minutes();
        $this->examine($medic, $pass);
        $this->assertSame('accepted', $enter()['result']);

        $place->update(['clearance_rule' => 'off']);
        $this->assertArrayNotHasKey('clearance', $enter());
        $this->withToken($gate)->getJson('/api/terminal/sync')->assertJsonPath('data.clearances', []);
    }

    public function test_medical_journal_and_gate_rule_in_admin(): void
    {
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
        $pass = $this->codes()->json('data.pass.code');
        $this->terminal('gate');
        $this->examine($this->terminal('medical'), $pass, 'denied');
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $gate = Terminal::where('type', 'gate')->firstOrFail();
        $point = Terminal::where('type', 'medical')->firstOrFail();

        $this->actingAs($this->user('hr', 'hr'))->get('/admin/medical_checks')->assertForbidden();
        $this->post("/admin/terminals/{$gate->id}/clearance", ['clearance_rule' => 'off'])->assertForbidden();
        $safety = $this->user('safety', 'safety');
        $this->assertTrue($safety->can('browse', new MenuItem(['route' => 'admin.medical-checks', 'url' => ''])));
        $this->actingAs($safety)->get('/admin/medical_checks')->assertOk()->assertSee('Имя 100')->assertSee('label-danger', false);
        $this->get('/admin/medical_checks?decision=allowed')->assertDontSee('Имя 100');
        $this->get('/admin/medical_checks?number=100')->assertSee('Имя 100');
        $this->get('/admin/medical_checks?number=101')->assertDontSee('Имя 100');
        $this->get('/admin/medical_checks?date=2026-12-09')->assertSee('осмотров нет');
        $this->get('/admin/terminals')->assertForbidden();

        $this->actingAs($this->user('it', 'it'))->get('/admin/terminals')->assertOk()->assertSee('Осмотр')->assertDontSee('Не допущен');
        $this->post("/admin/terminals/{$gate->id}/clearance", ['clearance_rule' => 'x'])->assertSessionHasErrors('clearance_rule');
        $this->post("/admin/terminals/{$gate->id}/clearance", ['clearance_rule' => 'require'])->assertSessionHasNoErrors();
        $this->assertSame('require', $gate->fresh()->clearance_rule);
        $this->post("/admin/terminals/{$point->id}/clearance", ['clearance_rule' => 'off'])->assertNotFound();
    }

    public function test_kiosk_shows_own_data_by_a_pass(): void
    {
        $issued = $this->codes()->json('data');
        $other = $this->user('200');
        foreach ([$this->user, $other] as $user) {
            MedicalExam::create(['user_id' => $user->id, 'due_at' => $user->is($other) ? '2027-05-05' : '2027-01-20']);
        }
        WorkDay::create(['user_id' => $this->user->id, 'date' => '2026-12-09', 'type' => 'day']);
        WorkDay::create(['user_id' => $this->user->id, 'date' => '2026-12-24', 'type' => 'day']);
        $done = Briefing::create(['title_ru' => 'Огонь', 'title_kz' => 'От', 'content_ru' => 'x', 'content_kz' => 'x', 'valid_days' => 30, 'is_active' => true]);
        Briefing::create(['title_ru' => 'Высота', 'title_kz' => 'Биіктік', 'content_ru' => 'x', 'content_kz' => 'x', 'is_active' => true]);
        BriefingCompletion::create(['briefing_id' => $done->id, 'user_id' => $this->user->id, 'completed_at' => now()]);
        $token = $this->terminal('kiosk');
        auth()->forgetGuards();
        $open = fn (string $code) => $this->withToken($token)->postJson('/api/terminal/kiosk', ['code' => $code]);

        $response = $open($this->show($issued['pass']['code']))->assertOk()->assertJsonPath('data.result', 'accepted')
            ->assertJsonPath('data.summary.employee', ['name' => 'Имя 100', 'employee_number' => '100'])
            ->assertJsonPath('data.summary.medical_exam.due_at', '2027-01-20')
            ->assertJsonPath('data.summary.clearance', null)
            ->assertJsonPath('data.summary.leave', null);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(['2026-12-10', '2026-12-11'], array_column($response->json('data.summary.schedule.days'), 'date'));
        $this->assertSame('08:00', $response->json('data.summary.schedule.days.0.starts_at'));
        $this->assertSame([['Высота', 'pending'], ['Огонь', 'done']], array_map(fn ($b) => [$b['title_ru'], $b['status']], $response->json('data.summary.briefings')));

        // Талон, старый снимок экрана и заблокированный пропуск данных не открывают
        $open($this->show($issued['meals'][0]['code']))->assertJsonPath('data', ['result' => 'wrong_kind', 'summary' => null]);
        $open($this->show($issued['pass']['code'], now()->getTimestamp() - 61))->assertJsonPath('data', ['result' => 'invalid', 'summary' => null]);
        $this->user->forceFill(['pass_blocked_at' => now()])->save();
        $open($this->show($issued['pass']['code']))->assertJsonPath('data', ['result' => 'blocked', 'summary' => null]);
        $this->assertSame(['accepted', 'wrong_kind', 'invalid', 'blocked'], TerminalEvent::orderBy('id')->pluck('result')->all());

        config(['services.demo_data' => true]);
        $this->user->forceFill(['pass_blocked_at' => null])->save();
        $open($this->show($issued['pass']['code']))->assertJsonPath('data.summary.leave.is_demo', true);
    }

    public function test_kiosk_is_only_a_kiosk(): void
    {
        $pass = $this->codes()->json('data.pass.code');
        $kiosk = $this->terminal('kiosk');
        $gate = $this->terminal('gate');
        auth()->forgetGuards();
        $this->withToken($kiosk)->getJson('/api/terminal/sync')->assertOk()->assertJsonPath('data.employees', [])->assertJsonPath('data.clearances', []);
        $this->send($kiosk, $this->event($pass))->assertNotFound();
        $this->withToken($gate)->postJson('/api/terminal/kiosk', ['code' => $this->show($pass)])->assertNotFound();
        $this->withToken('x')->postJson('/api/terminal/kiosk', ['code' => $this->show($pass)])->assertUnauthorized();
        $this->assertSame(0, TerminalEvent::count());

        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
        $it = $this->user('it', 'it');
        $this->withToken($kiosk)->postJson('/api/terminal/kiosk', ['code' => $this->show($pass)])->assertOk();
        auth()->forgetGuards();
        auth()->shouldUse('web');
        $this->withoutMiddleware(ValidateCsrfToken::class)->actingAs($it)->get('/admin/terminals')->assertOk()->assertSee('Киоск самообслуживания')->assertSee('Киоск</td>', false);
        $this->post('/admin/terminals/scanners', ['scanner_number' => '100', 'terminal_id' => Terminal::where('type', 'kiosk')->value('id')])->assertSessionHasErrors('terminal_id');
        $this->post('/admin/terminals/scanners', ['scanner_number' => '100', 'terminal_id' => Terminal::where('type', 'gate')->value('id')])->assertSessionHasNoErrors();
    }
}
