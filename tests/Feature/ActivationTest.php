<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class ActivationTest extends TestCase
{
    use RefreshDatabase;

    private array $sms = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.sms.driver' => 'log']);
        Log::listen(fn ($m) => $this->sms[] = $m->message);
        User::forceCreate([
            'role_id' => Role::create(['name' => 'user', 'display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => 'i@mmg.kz', 'password' => 'secret123',
            'employee_number' => '100', 'phone' => '77000000000',
        ]);
    }

    private function activate(): array
    {
        $this->postJson('/api/activation/start', ['identifier' => '100'])->assertOk();
        preg_match('/(\d{6})$/', end($this->sms), $m);

        return $this->postJson('/api/activation/confirm', [
            'identifier' => '100', 'code' => $m[1], 'pin' => '1234', 'consent' => true,
        ])->assertOk()->json();
    }

    public function test_activation_then_pin_login(): void
    {
        $device = $this->activate();
        $this->postJson('/api/pin-login', $device + ['pin' => '1234'])->assertOk()->assertJsonStructure(['token']);
        $this->assertDatabaseCount('consents', 1);
    }

    public function test_five_wrong_pins_require_new_activation(): void
    {
        $device = $this->activate();
        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/pin-login', $device + ['pin' => '0000'])->assertStatus(400);
        }
        $this->postJson('/api/pin-login', $device + ['pin' => '0000'])->assertUnauthorized();
        $this->postJson('/api/pin-login', $device + ['pin' => '1234'])->assertUnauthorized();
    }

    public function test_unknown_employee_gets_same_answer_and_no_sms(): void
    {
        $this->postJson('/api/activation/start', ['identifier' => '999'])->assertOk();
        $this->assertSame([], $this->sms);
    }

    public function test_stub_works_only_for_listed_ordinary_users(): void
    {
        $this->app['env'] = 'production';
        config(['services.sms.driver' => 'stub', 'services.sms.stub_code' => '246810', 'services.sms.stub_users' => '']);
        $data = ['identifier' => '100', 'code' => '246810', 'pin' => '1234', 'consent' => true];

        $this->postJson('/api/activation/start', ['identifier' => '100'])->assertOk();
        $this->postJson('/api/activation/confirm', $data)->assertStatus(400);

        config(['services.sms.stub_users' => (string) User::first()->id]);
        $this->postJson('/api/activation/start', ['identifier' => '100'])->assertOk();
        $this->postJson('/api/activation/confirm', $data)->assertOk();

        User::first()->update(['role_id' => Role::create(['name' => 'admin', 'display_name' => 'A'])->id]);
        \App\Models\SmsCode::query()->delete();
        $this->postJson('/api/activation/start', ['identifier' => '100'])->assertOk();
        $this->assertDatabaseCount('sms_codes', 0);
    }

    public function test_disabled_without_provider(): void
    {
        config(['services.sms.driver' => null]);
        $this->postJson('/api/activation/start', ['identifier' => '100'])->assertStatus(503);
    }
}
