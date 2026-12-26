<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\WorkDay;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DemoWorkSchedule extends Command
{
    protected $signature = 'schedule:demo {employee_number : Табельный номер}
        {--pattern=15/15 : Дней на вахте / дней отдыха}
        {--remove : Только удалить тестовые записи}';
    protected $description = 'Тестовый график и табель на прошлый, текущий и следующий месяц';

    public function handle(): int
    {
        $user = User::where('employee_number', $this->argument('employee_number'))->first();
        if (! $user) {
            $this->error('Сотрудник не найден');

            return self::FAILURE;
        }
        if (! preg_match('#^([1-9]\d?)/([1-9]\d?)$#', $this->option('pattern'), $pattern)) {
            $this->error('Вахта указывается так: 15/15');

            return self::FAILURE;
        }

        $added = DB::transaction(function () use ($user, $pattern) {
            WorkDay::where('user_id', $user->id)->where('is_demo', true)->delete();

            if ($this->option('remove')) {
                return 0;
            }
            // Настоящие дни остаются как есть
            $real = WorkDay::where('user_id', $user->id)->get()->map(fn (WorkDay $day) => $day->date->toDateString())->all();
            $days = array_filter(
                $this->days($user, (int) $pattern[1], (int) $pattern[2]),
                fn (array $day) => ! in_array($day['date'], $real, true)
            );
            WorkDay::insert($days);

            return count($days);
        });
        $this->info($this->option('remove') ? 'Тестовые записи удалены' : "Добавлено дней: $added");

        return self::SUCCESS;
    }

    private function days(User $user, int $on, int $off): array
    {
        $today = CarbonImmutable::today();
        $start = $today->startOfMonth()->subMonth();
        $count = (int) $start->diffInDays($start->addMonths(3));
        $days = [];

        for ($i = 0; $i < $count; $i++) {
            $date = $start->addDays($i);
            $position = $i % ($on + $off);
            $isShift = $position < $on;
            $isNight = $isShift && $position >= intdiv($on + 1, 2);
            $isPast = $date->lt($today);
            $days[] = [
                'user_id' => $user->id,
                'date' => $date->toDateString(),
                'type' => $isShift ? ($isNight ? 'night' : 'day') : 'off',
                'is_rotation' => $isShift,
                'starts_at' => $isShift ? ($isNight ? '20:00' : '08:00') : null,
                'ends_at' => $isShift ? ($isNight ? '08:00' : '20:00') : null,
                'planned_hours' => $isShift ? 11 : 0,
                'worked_hours' => $isPast ? ($isShift ? 11 : 0) : null,
                'is_demo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        return $days;
    }
}
