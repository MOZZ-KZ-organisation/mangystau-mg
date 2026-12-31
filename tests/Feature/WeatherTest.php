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

    public function test_returns_three_places_in_both_languages_from_one_request_each(): void
    {
        $this->travelTo('2026-12-29 06:00:00 UTC');
        $point = fn (string $time, float $t) => ['time' => $time, 'data' => [
            'instant' => ['details' => ['air_temperature' => $t, 'wind_speed' => 5]],
            'next_6_hours' => ['summary' => ['symbol_code' => 'lightrainshowers_day']],
        ]];
        Http::fake(['api.met.no/*' => Http::response(['properties' => ['timeseries' => [
            $point('2026-12-29T06:00:00Z', -3), $point('2026-12-29T12:00:00Z', 2),
        ]]])]);

        $this->getJson('/api/weather?lang=kz')->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.name', 'Қаламқас')->assertJsonPath('data.0.days.0.min', -3)
            ->assertJsonPath('data.0.days.0.max', 2)->assertJsonPath('data.0.now.description', 'Жаңбыр');
        $this->getJson('/api/weather?lang=ru')->assertJsonPath('data.0.now.description', 'Дождь');
        Http::assertSentCount(3);
        Http::assertSent(fn ($r) => str_contains($r->header('User-Agent')[0], 'MangystauMG'));
    }

    public function test_unavailable_when_the_provider_fails(): void
    {
        Http::fake(['*' => Http::response([], 500)]);
        $this->getJson('/api/weather')->assertStatus(503);
    }
}
