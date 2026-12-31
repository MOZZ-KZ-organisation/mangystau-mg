<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class WeatherTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::forceCreate([
            'role_id' => Role::create(['name' => 'user', 'display_name' => 'U'])->id,
            'name' => 'a', 'email' => 'a@mmg.kz', 'password' => 'secret123',
        ]));
    }

    public function test_returns_three_places_and_caches_them(): void
    {
        config(['weather.key' => 'k']);
        $point = fn (int $dt, float $t) => ['dt' => $dt, 'main' => ['temp' => $t], 'wind' => ['speed' => 5], 'weather' => [['description' => 'ашық', 'icon' => '01d']]];
        Http::fake(['api.openweathermap.org/*' => Http::response(['list' => [$point(1798527600, -3), $point(1798538400, 2)]])]);

        $this->getJson('/api/weather?lang=kz')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.name', 'Қаламқас')->assertJsonPath('data.0.days.0.min', -3)->assertJsonPath('data.0.days.0.max', 2);
        $this->getJson('/api/weather?lang=kz')->assertOk();
        Http::assertSentCount(3);
    }

    public function test_unavailable_without_key_or_provider(): void
    {
        config(['weather.key' => null]);
        $this->getJson('/api/weather')->assertStatus(503);

        config(['weather.key' => 'k']);
        Http::fake(['*' => Http::response([], 500)]);
        $this->getJson('/api/weather')->assertStatus(503);
    }
}
