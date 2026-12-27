<?php

namespace Tests\Feature;

use App\Models\SmsCode;
use App\Models\User;
use App\Models\UserDevice;
use App\Models\WorkDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class DemoEmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::create(['name' => 'user', 'display_name' => 'U']);
        // Как на сервере: постоянный код есть, но этого сотрудника в списке нет
        config(['services.sms.driver' => 'stub', 'services.sms.stub_code' => '246810', 'services.sms.stub_users' => '']);
    }

    private function demo(): string
    {
        $this->assertSame(0, Artisan::call('employee:demo', ['employee_number' => '900001']));
        preg_match('/Код для входа: (\d{6})/', Artisan::output(), $m);

        return $m[1];
    }

    private function signIn(string $code)
    {
        $this->postJson('/api/activation/start', ['identifier' => '900001'])->assertOk();

        return $this->postJson('/api/activation/confirm', [
            'identifier' => '900001', 'code' => $code, 'pin' => '1234', 'consent' => true,
        ]);
    }

    public function test_signs_in_once_and_gets_pass_with_real_meal(): void
    {
        $code = $this->demo();
        $token = $this->signIn($code)->assertOk()->json('token');
        $this->signIn($code)->assertStatus(400);

        $key = sodium_bin2base64(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()), SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        $this->withToken($token)->postJson('/api/qr-codes', ['device_key' => $key])->assertOk()
            ->assertJsonPath('data.employee.employee_number', '900001')
            ->assertJsonPath('data.meals.0.date', now()->toDateString())
            ->assertJsonPath('data.meals.0.is_demo', false);
    }

    public function test_code_expires(): void
    {
        $code = $this->demo();
        $this->travel(16)->minutes();
        $this->signIn($code)->assertStatus(400);
    }

    public function test_second_run_gives_new_code_without_duplicates(): void
    {
        $this->demo();
        $this->signIn($this->demo())->assertOk();
        $this->assertSame(1, User::count());
        $this->assertSame(7, WorkDay::count());
    }

    public function test_remove_deletes_everything_and_real_employee_is_safe(): void
    {
        $this->signIn($this->demo())->assertOk();
        $real = User::forceCreate(['role_id' => Role::first()->id, 'name' => 'Иванов', 'email' => 'i@mmg.kz', 'password' => 'secret123', 'employee_number' => '100']);

        $this->artisan('employee:demo', ['employee_number' => '100'])->assertFailed();
        $this->artisan('employee:demo', ['employee_number' => '100', '--remove' => true])->assertFailed();
        $this->assertFalse(SmsCode::where('user_id', $real->id)->exists());

        $this->artisan('employee:demo', ['employee_number' => '900001', '--remove' => true])->assertSuccessful();
        $this->assertSame([$real->id], User::pluck('id')->all());
        $this->assertSame([0, 0], [UserDevice::count(), WorkDay::count()]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('consents', 0);
    }
}
