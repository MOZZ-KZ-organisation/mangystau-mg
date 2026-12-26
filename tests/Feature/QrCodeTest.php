<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use App\Models\WorkDay;
use App\Support\QrCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $phone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-10 07:00');
        $this->user = User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => 'i@mmg.kz', 'employee_number' => '100', 'password' => 'secret123',
        ]);
        $this->phone = sodium_crypto_sign_keypair();
    }

    private function encode(string $value): string
    {
        return sodium_bin2base64($value, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    private function issue(array $data = [])
    {
        $device = UserDevice::firstOrCreate(['user_id' => $this->user->id], [
            'id' => (string) Str::uuid(), 'secret_hash' => 'x', 'pin_hash' => 'x',
        ]);

        return $this->withToken($device->issueToken($this->user))->postJson('/api/qr-codes', $data + [
            'device_key' => $this->encode(sodium_crypto_sign_publickey($this->phone)),
        ]);
    }

    private function day(string $date, string $type, ?string $from = null, ?string $to = null, bool $isDemo = false): void
    {
        WorkDay::create(['user_id' => $this->user->id, 'date' => $date, 'type' => $type,
            'starts_at' => $from, 'ends_at' => $to, 'is_demo' => $isDemo]);
    }

    /** То же, что делает приложение каждые 15 секунд */
    private function show(string $issued, ?int $time = null, ?string $phone = null): string
    {
        $code = $issued . '.' . ($time ?? now()->getTimestamp());

        return $code . '.' . $this->encode(sodium_crypto_sign_detached($code, sodium_crypto_sign_secretkey($phone ?? $this->phone)));
    }

    private function scan(string $code): ?array
    {
        return QrCode::verify($code, QrCode::publicKey(), now()->getTimestamp());
    }

    public function test_terminal_accepts_a_fresh_pass_for_seven_days(): void
    {
        $pass = $this->issue()->assertOk()->assertJsonPath('data.employee', ['name' => 'Иванов', 'employee_number' => '100'])
            ->assertJsonPath('data.meals', [])->json('data.pass');

        $this->assertSame($this->user->id, $this->scan($this->show($pass['code']))['user_id']);
        $this->assertSame('P1', $this->scan($this->show($pass['code']))['kind']);

        $photo = $this->show($pass['code']);
        $this->travel(60)->seconds();
        $this->assertNotNull($this->scan($photo));
        $this->travel(1)->seconds();
        $this->assertNull($this->scan($photo), 'Снимок экрана должен устареть');

        $this->travelTo('2026-12-17 06:59:59');
        $this->assertNotNull($this->scan($this->show($pass['code'])));
        $this->travelTo('2026-12-17 07:00');
        $this->assertNull($this->scan($this->show($pass['code'])));
    }

    public function test_terminal_rejects_forged_codes(): void
    {
        $pass = $this->issue()->json('data.pass.code');
        $stranger = sodium_crypto_sign_keypair();

        $this->assertNull($this->scan($this->show($pass, null, $stranger)), 'Чужой телефон');
        $otherUser = preg_replace('/^P1\.\d+/', 'P1.999', $pass);
        $this->assertNull($this->scan($this->show($otherUser)), 'Чужой номер');
        $this->assertNull($this->scan($this->show(preg_replace('/^P1/', 'M1', $pass))), 'Пропуск вместо талона');
        $otherKey = str_replace($this->encode(sodium_crypto_sign_publickey($this->phone)), $this->encode(sodium_crypto_sign_publickey($stranger)), $pass);
        $this->assertNull($this->scan($this->show($otherKey, null, $stranger)), 'Подменённый ключ');
        $this->assertNull($this->scan($this->show($pass, now()->getTimestamp() + 61)), 'Код из будущего');
        foreach (['', 'P1', $pass, $this->show($pass) . "\n", $this->show($pass) . '.1'] as $code) {
            $this->assertNull($this->scan($code));
        }
        $code = $this->show($pass);
        $this->assertNull(QrCode::verify($code, $this->encode(sodium_crypto_sign_publickey($stranger)), now()->getTimestamp()));
    }

    public function test_one_meal_ticket_for_each_shift(): void
    {
        $this->day('2026-12-08', 'night', '20:00', '08:00');
        $this->day('2026-12-09', 'night', '20:00', '08:00');
        $this->day('2026-12-10', 'off');
        $this->day('2026-12-11', 'day', '08:00', '20:00');
        $this->day('2026-12-12', 'vacation');
        $this->day('2026-12-13', 'day');
        $this->day('2026-12-14', 'day', '08:00', '20:00', true);
        $this->day('2026-12-17', 'day', '08:00', '20:00');

        $meals = $this->issue()->json('data.meals');

        $this->assertSame(['2026-12-09', '2026-12-11', '2026-12-13', '2026-12-14'], array_column($meals, 'date'));
        $this->assertSame([false, false, false, true], array_column($meals, 'is_demo'));
        $time = fn (string $value) => now()->parse($value)->getTimestamp();
        $this->assertSame([$time('2026-12-09 20:00'), $time('2026-12-10 08:00')], [$meals[0]['valid_from'], $meals[0]['valid_to']]);
        $this->assertSame([$time('2026-12-13'), $time('2026-12-14')], [$meals[2]['valid_from'], $meals[2]['valid_to']]);

        $this->assertSame('M1', $this->scan($this->show($meals[0]['code']))['kind']);
        $this->assertNull($this->scan($this->show($meals[1]['code'])), 'Смена ещё не началась');
        $this->travelTo('2026-12-14 12:00');
        $this->assertSame('D1', $this->scan($this->show($meals[3]['code']))['kind']);
    }

    public function test_only_an_activated_employee_gets_codes(): void
    {
        $this->postJson('/api/qr-codes')->assertUnauthorized();
        foreach ([null, 'x', str_repeat('!', 43), str_repeat('A', 44), ['x']] as $key) {
            $this->issue(['device_key' => $key])->assertUnprocessable();
        }
        auth()->forgetGuards();
        $this->withToken($this->user->createToken('auth_token')->plainTextToken)->postJson('/api/qr-codes')
            ->assertForbidden()->assertJsonPath('message', 'EMPLOYEE_LOGIN_REQUIRED');
    }

    public function test_app_and_server_use_the_same_format(): void
    {
        // Этот же пример проверяет тест приложения test/qr_pass_test.dart
        $phone = sodium_crypto_sign_seed_keypair(str_repeat("\x01", 32));
        $server = sodium_crypto_sign_seed_keypair(str_repeat("\x02", 32));
        $body = 'P1.12.1796900000.1797504800.' . $this->encode(sodium_crypto_sign_publickey($phone));
        $issued = $body . '.' . $this->encode(sodium_crypto_sign_detached($body, sodium_crypto_sign_secretkey($server)));
        $code = $this->show($issued, 1796900100, $phone);
        $this->assertSame('P1.12.1796900000.1797504800.iojj3XQJ8ZX9UtstPLpdcspnCb8dlBIb83SIAbQPb1w.'
            . 'KAJRIi87nOXYdjdFkhJCoKwirT_h8VnlbHOW0wGYnjIi3O2nDCbU1OhL3PEeE_4JvSexAQSJzzYPqok7kgFOCA.1796900100.'
            . '7_FtVVhG_4xQSxyPT3dmpJtDx_LH-DImfAu2ri3F5UXc4uh3V-vu0scRHLvzfeVXt-yw9sVM8HhkKIpXrbUuBQ', $code);
        $this->assertSame(12, QrCode::verify($code, $this->encode(sodium_crypto_sign_publickey($server)), 1796900100)['user_id']);
    }
}
