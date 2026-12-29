<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class IntegrationStubTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(string $login): User
    {
        $user = User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id,
            'name' => $login, 'email' => "$login@mmg.kz", 'password' => 'secret123',
        ]);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_demo_data_is_off_by_default(): void
    {
        $this->signIn('a');
        foreach (['/api/payslips', '/api/leave-balance', '/api/edo/documents'] as $url) {
            $this->getJson($url)->assertStatus(503);
        }
    }

    public function test_demo_data_is_marked_and_adds_up(): void
    {
        config(['services.demo_data' => true]);
        $this->signIn('a');

        $slip = $this->getJson('/api/payslips')->assertOk()->assertJsonPath('demo', true)->json('data.0');
        $this->assertSame($slip['accrued'] - $slip['withheld'], $slip['to_pay']);
        $this->postJson('/api/edo/documents/demo-1/acknowledge')->assertOk();
        $this->postJson('/api/edo/documents/demo-1/acknowledge')->assertOk();
        $this->assertDatabaseCount('edo_acknowledgements', 1);
        $this->assertNotNull($this->getJson('/api/edo/documents')->json('data.0.acknowledged_at'));
        $this->postJson('/api/edo/documents/other/acknowledge')->assertNotFound();
    }

    public function test_push_token_moves_to_the_last_user_of_the_phone(): void
    {
        $data = ['token' => 'abc', 'platform' => 'android'];
        $this->signIn('a');
        $this->postJson('/api/push-token', $data)->assertOk();
        $second = $this->signIn('b');
        $this->postJson('/api/push-token', $data)->assertOk();

        $this->assertDatabaseCount('push_tokens', 1);
        $this->assertDatabaseHas('push_tokens', ['user_id' => $second->id]);
    }
}
