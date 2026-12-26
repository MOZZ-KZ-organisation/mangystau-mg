<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class WorkScheduleTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $number = '100'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id,
            'name' => 'Иванов', 'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
        ]);
    }

    private function day(User $user, string $date, array $data = []): WorkDay
    {
        return WorkDay::create($data + ['user_id' => $user->id, 'date' => $date, 'type' => 'off']);
    }

    public function test_requires_a_token_and_a_valid_month(): void
    {
        $this->getJson('/api/work-schedule?month=2026-12')->assertUnauthorized();

        Sanctum::actingAs($this->user());
        foreach (['', '?month=2026-13', '?month=2026-12-01', '?month[]=2026-12'] as $query) {
            $this->getJson("/api/work-schedule$query")->assertUnprocessable();
        }
    }

    public function test_returns_only_own_days_of_the_month_with_totals(): void
    {
        $user = $this->user();
        $night = ['type' => 'night', 'is_rotation' => true, 'starts_at' => '20:00', 'ends_at' => '08:00', 'planned_hours' => 11];
        $this->day($user, '2026-11-30', $night);
        $this->day($user, '2026-12-31', $night);
        $this->day($user, '2026-12-01', ['worked_hours' => 12.5, 'overtime_hours' => 1.5] + $night);
        $this->day($user, '2026-12-02', ['worked_hours' => 0]);
        $this->day($user, '2027-01-01', $night);
        $this->day($this->user('200'), '2026-12-05', ['worked_hours' => 8] + $night);
        Sanctum::actingAs($user);

        $data = $this->getJson('/api/work-schedule?month=2026-12')->assertOk()->json('data');

        $this->assertSame(['2026-12-01', '2026-12-02', '2026-12-31'], array_column($data['days'], 'date'));
        $this->assertEquals([
            'date' => '2026-12-01', 'type' => 'night', 'is_rotation' => true, 'starts_at' => '20:00', 'ends_at' => '08:00',
            'planned_hours' => 11, 'worked_hours' => 12.5, 'overtime_hours' => 1.5,
        ], $data['days'][0]);
        $this->assertNull($data['days'][2]['worked_hours']);
        $this->assertEquals([
            'planned_shifts' => 2, 'planned_hours' => 22, 'worked_shifts' => 1, 'worked_hours' => 12.5, 'overtime_hours' => 1.5,
        ], $data['totals']);
        $this->assertFalse($data['is_demo']);
    }

    public function test_demo_data_never_changes_real_days(): void
    {
        $this->travelTo('2026-12-10 12:00');
        $user = $this->user();
        $this->day($user, '2026-12-03', ['type' => 'vacation']);
        Sanctum::actingAs($user);

        // Повторный запуск не создаёт дублей
        $this->artisan('schedule:demo', ['employee_number' => '100'])->assertSuccessful();
        $this->artisan('schedule:demo', ['employee_number' => '100'])->assertSuccessful();
        $this->assertDatabaseCount('work_days', 30 + 31 + 31);
        $data = $this->getJson('/api/work-schedule?month=2026-12')->json('data');
        $this->assertTrue($data['is_demo']);
        $this->assertSame('vacation', $data['days'][2]['type']);
        $this->assertNotNull($data['days'][8]['worked_hours']);
        $this->assertNull($data['days'][9]['worked_hours']);

        $this->artisan('schedule:demo', ['employee_number' => '100', '--remove' => true])->assertSuccessful();
        $this->assertDatabaseCount('work_days', 1);
    }

    public function test_demo_rejects_wrong_input(): void
    {
        $this->artisan('schedule:demo', ['employee_number' => '404'])->assertFailed();
        $this->user();
        $this->artisan('schedule:demo', ['employee_number' => '100', '--pattern' => '0/0'])->assertFailed();
        $this->assertDatabaseCount('work_days', 0);
    }
}
