<?php

namespace Tests\Feature;

use App\Models\ShiftCheckIn;
use App\Models\User;
use App\Models\WorkDay;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class ShiftCheckInTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id, 'name' => "Имя $number",
            'email' => "$number@mmg.kz", 'employee_number' => $number, 'password' => 'secret123',
        ]);
    }

    private function shift(User $user, string $date, ?string $from = '08:00', ?string $to = '20:00', string $type = 'day'): void
    {
        WorkDay::create(['user_id' => $user->id, 'date' => $date, 'type' => $type, 'starts_at' => $from, 'ends_at' => $to]);
    }

    private function checkIn(User $user, string $now, int $secondsAgo = 0)
    {
        $this->travelTo($now);
        Sanctum::actingAs($user);

        return $this->postJson('/api/shift-check-ins', ['seconds_ago' => $secondsAgo]);
    }

    public function test_first_check_in_of_a_shift_stays(): void
    {
        $this->postJson('/api/shift-check-ins', ['seconds_ago' => 0])->assertUnauthorized();
        $me = $this->user('100');
        $this->shift($me, '2027-01-11');
        $this->checkIn($me, '2027-01-11 07:50')->assertCreated()->assertJsonPath('data.date', '2027-01-11');
        $this->checkIn($me, '2027-01-11 09:00')->assertOk();
        $row = ShiftCheckIn::sole();
        $this->assertSame(['07:50', '08:00', true, null], [$row->checked_in_at->format('H:i'), $row->shift_starts_at->format('H:i'), $row->is_planned, $row->lateMinutes()]);
        foreach ([-1, 32 * 86400, 'x', null] as $bad) {
            $this->postJson('/api/shift-check-ins', ['seconds_ago' => $bad])->assertUnprocessable();
        }
    }

    public function test_offline_check_in_keeps_its_time(): void
    {
        $me = $this->user('100');
        $this->shift($me, '2027-01-11');
        $this->checkIn($me, '2027-01-12 10:00', 26 * 3600 - 300)->assertCreated()->assertJsonPath('data.date', '2027-01-11');
        $row = ShiftCheckIn::sole();
        $this->assertSame('2027-01-11 08:05', $row->checked_in_at->format('Y-m-d H:i'));
        $this->assertSame([5, true], [$row->lateMinutes(), $row->wasOffline()]);
    }

    public function test_finds_the_right_shift(): void
    {
        $night = $this->user('100');
        $this->shift($night, '2027-01-11', '20:00', '08:00', 'night');
        $this->shift($night, '2027-01-12', '20:00', '08:00', 'night');
        $this->checkIn($night, '2027-01-12 00:30')->assertJsonPath('data.date', '2027-01-11');
        $this->checkIn($night, '2027-01-12 18:00')->assertCreated()->assertJsonPath('data.date', '2027-01-12');
        $this->checkIn($night, '2027-01-13 08:00')->assertCreated()->assertJsonPath('data.date', '2027-01-13');
        $this->assertFalse(ShiftCheckIn::latest('id')->first()->is_planned);

        // Смена с полуночи: отмечаются накануне
        $midnight = $this->user('101');
        $this->shift($midnight, '2027-01-12', '00:00', '12:00');
        $this->checkIn($midnight, '2027-01-11 21:59')->assertJsonPath('data.date', '2027-01-11');
        $this->checkIn($midnight, '2027-01-11 22:00')->assertJsonPath('data.date', '2027-01-12');

        // Без времени в графике смена идёт весь день
        $all = $this->user('102');
        $this->shift($all, '2027-01-11', null, null);
        $this->shift($all, '2027-01-12', null, null);
        $this->checkIn($all, '2027-01-11 23:00')->assertJsonPath('data.date', '2027-01-11');
        $this->assertNull(ShiftCheckIn::latest('id')->first()->shift_starts_at);
        // Выходной — не смена
        $off = $this->user('103');
        $this->shift($off, '2027-01-11', null, null, 'off');
        $this->checkIn($off, '2027-01-11 09:00');
        $this->assertFalse(ShiftCheckIn::latest('id')->first()->is_planned);
    }

    public function test_employee_gets_own_shifts_and_check_ins(): void
    {
        $me = $this->user('100');
        $other = $this->user('101');
        foreach (['2027-01-09', '2027-01-10', '2027-01-11', '2027-01-24', '2027-01-25'] as $date) {
            $this->shift($me, $date);
            $this->shift($other, $date);
        }
        $this->shift($me, '2027-01-12', null, null, 'off');
        $this->shift($me, '2027-01-13', null, null);
        $this->checkIn($other, '2027-01-11 07:50');
        $this->checkIn($me, '2027-01-11 07:55');
        $data = $this->getJson('/api/shift-check-ins')->assertOk()->json('data');
        $this->assertSame(['2027-01-10', '2027-01-11', '2027-01-13', '2027-01-24'], array_column($data['shifts'], 'date'));
        $this->assertStringStartsWith('2027-01-11T06:00:00', $data['shifts'][1]['opens_at']);
        $this->assertStringStartsWith('2027-01-11T20:00:00', $data['shifts'][1]['ends_at']);
        $this->assertNull($data['shifts'][2]['starts_at']);
        $this->assertCount(1, $data['check_ins']);
        $this->assertStringStartsWith('2027-01-11T07:55:00', $data['check_ins'][0]['checked_in_at']);
    }

    public function test_hr_sees_who_is_late_or_missing(): void
    {
        Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]);
        (new CabinetRolesSeeder())->run();
        $hr = $this->user('hr', 'hr');
        [$ok, $late, $missing, $evening, $gone] = array_map(fn ($n) => $this->user($n), ['201', '202', '203', '204', '205']);
        foreach ([$ok, $late, $missing, $gone] as $user) {
            $this->shift($user, '2027-01-11');
        }
        $this->shift($evening, '2027-01-11', '20:00', '08:00', 'night');
        $this->shift($ok, '2027-01-12');
        $gone->forceFill(['access_blocked_at' => now()])->save();
        // Меньше минуты — не опоздание
        $this->checkIn($ok, '2027-01-11 08:00:59');
        $this->checkIn($late, '2027-01-11 08:12:00');
        $this->travelTo('2027-01-11 12:00');

        $this->actingAs($hr, 'web')->get('/admin/shift_check_ins')->assertOk()
            ->assertSee(['Имя 201', 'Имя 202', 'позже на 12 мин', 'Отметились (2)', 'Опоздали (1)', 'Не отметились (1)'])->assertDontSee('Имя 203');
        $this->get('/admin/shift_check_ins?show=late')->assertSee('Имя 202')->assertDontSee('Имя 201');
        $this->get('/admin/shift_check_ins?show=missing')->assertSee('Имя 203')->assertDontSee('Имя 204')->assertDontSee('Имя 205')->assertDontSee('Имя 201');
        $this->get('/admin/shift_check_ins?number=202')->assertSee('Имя 202')->assertDontSee('Имя 201');
        $this->get('/admin/shift_check_ins?date=2027-01-10')->assertSee('Записей нет');
        $this->get('/admin/shift_check_ins?date=2027-01-12&show=missing')->assertSee('Записей нет')->assertDontSee('Имя 201');
        $this->travelTo('2027-01-12 09:00');
        $this->get('/admin/shift_check_ins?date=2027-01-11&show=missing')->assertSee('Имя 203')->assertSee('Имя 204');

        $safety = $this->user('safety', 'safety');
        $this->actingAs($safety, 'web')->get('/admin/shift_check_ins')->assertForbidden();
        $item = new MenuItem(['route' => 'admin.shift-check-ins', 'url' => '']);
        $this->assertSame([false, true], [$safety->can('browse', $item), $hr->can('browse', $item)]);
    }
}
