<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class SessionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::forceCreate([
            'role_id' => Role::create(['name' => 'user', 'display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => 'i@mmg.kz', 'password' => 'secret123',
        ]);
    }

    /** @return array{0: UserDevice, 1: string} */
    private function device(): array
    {
        $device = UserDevice::create([
            'id' => (string) Str::uuid(), 'user_id' => $this->user->id,
            'secret_hash' => hash('sha256', 'secret'), 'pin_hash' => Hash::make('1234'),
        ]);

        return [$device, $device->issueToken($this->user)];
    }

    private function pinLogin(UserDevice $device, string $pin)
    {
        return $this->postJson('/api/pin-login', [
            'device_id' => $device->id, 'device_secret' => 'secret', 'pin' => $pin,
        ]);
    }

    private function assertToken(string $token, bool $works): void
    {
        // Иначе в тесте остаётся сотрудник из прошлого запроса
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/user/profile')->assertStatus($works ? 200 : 401);
    }

    public function test_logout_ends_only_the_current_session(): void
    {
        [$device, $token] = $this->device();
        [, $otherToken] = $this->device();
        $emailToken = $this->user->createToken('auth_token')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertToken($token, false);
        $this->assertToken($otherToken, true);
        $this->assertToken($emailToken, true);
        $this->pinLogin($device, '1234')->assertUnauthorized();
    }

    public function test_email_session_can_log_out(): void
    {
        $token = $this->user->createToken('auth_token')->plainTextToken;
        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertToken($token, false);
    }

    public function test_device_token_expires_and_pin_gives_a_new_one(): void
    {
        [$device, $token] = $this->device();
        $emailToken = $this->user->createToken('auth_token')->plainTextToken;
        $this->travel(29)->days();
        $this->assertToken($token, true);
        $this->travel(2)->days();
        $this->assertToken($token, false);
        $this->assertToken($emailToken, true);
        $this->assertToken($this->pinLogin($device, '1234')->assertOk()->json('token'), true);
    }

    public function test_pin_login_replaces_the_previous_token(): void
    {
        [$device, $token] = $this->device();
        $this->pinLogin($device, '1234')->assertOk();
        $this->assertToken($token, false);
    }

    public function test_five_wrong_pins_revoke_only_this_device(): void
    {
        [$device, $token] = $this->device();
        [, $otherToken] = $this->device();
        for ($i = 0; $i < 4; $i++) {
            $this->pinLogin($device, '0000')->assertStatus(400);
        }
        $this->assertToken($token, true);
        $this->pinLogin($device, '0000')->assertUnauthorized();
        $this->assertToken($token, false);
        $this->assertToken($otherToken, true);
    }
}
