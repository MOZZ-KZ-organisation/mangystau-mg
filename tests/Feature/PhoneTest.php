<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class PhoneTest extends TestCase
{
    use RefreshDatabase;

    /** Номер пишется мимо модели, как старые данные */
    private function user(string $phone): User
    {
        static $n = 0;
        $n++;
        $user = User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => "u$n@mmg.kz", 'password' => 'secret123',
        ]);
        DB::table('users')->where('id', $user->id)->update(['phone' => $phone]);

        return $user->fresh();
    }

    public function test_known_formats_become_one(): void
    {
        foreach (['77001234567', '87001234567', '7001234567', '+7 (700) 123-45-67'] as $phone) {
            $this->assertSame('77001234567', Phone::normalize($phone));
        }
        $this->assertSame('12345', Phone::normalize('12345'));
        $this->assertNull(Phone::normalize(null));
    }

    public function test_profile_accepts_the_phone_in_one_format(): void
    {
        $user = $this->user('77000000000');
        Sanctum::actingAs($user);
        $this->putJson('/api/user/profile', ['phone' => '7001234567'])
            ->assertOk()->assertJsonPath('data.pending_contacts.phone', '77001234567');
        $this->putJson('/api/user/profile', ['phone' => '12345678901'])->assertJsonValidationErrors('phone');
    }

    public function test_phone_of_another_employee_is_refused_in_any_format(): void
    {
        $this->user('7001234567');
        Sanctum::actingAs($this->user('77000000000'));
        $this->putJson('/api/user/profile', ['phone' => '+77001234567'])->assertJsonValidationErrors('phone');
    }

    public function test_old_app_cannot_spoil_the_phone(): void
    {
        $user = $this->user('77001234567');
        Sanctum::actingAs($user);
        $this->putJson('/api/user/profile', ['email' => 'new@mmg.kz', 'phone' => '7700123456'])->assertOk();
        $this->assertSame('77001234567', $user->fresh()->phone);
        $this->assertSame(['phone' => null, 'email' => 'new@mmg.kz'], $user->pendingContacts()->first()->only('phone', 'email'));
    }

    public function test_command_fixes_only_clear_numbers(): void
    {
        $clear = $this->user('87051234567');
        $local = $this->user('7051112233');
        $cut = $this->user('7700123456');
        $first = $this->user('77021234567');
        $second = $this->user('7021234567');

        $this->artisan('phones:normalize')->assertSuccessful();
        $this->assertSame('87051234567', $clear->fresh()->phone);

        $this->artisan('phones:normalize --apply')->assertSuccessful();
        $this->assertSame('77051234567', $clear->fresh()->phone);
        $this->assertSame('77051112233', $local->fresh()->phone);
        $this->assertSame('7700123456', $cut->fresh()->phone);
        $this->assertSame('77021234567', $first->fresh()->phone);
        $this->assertSame('7021234567', $second->fresh()->phone);
    }
}
