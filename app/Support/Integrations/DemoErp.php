<?php

namespace App\Support\Integrations;

use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Заглушка вместо ERP заказчика: выдуманные, но постоянные для сотрудника цифры.
 * Ничего не пишет в базу. Настоящее подключение должно вернуть данные в том же виде.
 */
class DemoErp
{
    /** Последние шесть закрытых месяцев, свежие сверху */
    public function months(): array
    {
        $start = CarbonImmutable::today()->startOfMonth();

        return array_map(fn (int $i) => $start->subMonths($i)->format('Y-m'), range(1, 6));
    }

    public function payslip(User $user, string $month): array
    {
        $salary = 300000 + ($user->id % 20) * 5000;
        $accruals = [
            ['name' => 'Оклад (ДЕМО)', 'amount' => $salary],
            ['name' => 'Вахтовая надбавка (ДЕМО)', 'amount' => intdiv($salary, 5)],
        ];
        // Ставки условные: это не расчёт налогов
        $deductions = [['name' => 'Удержания (ДЕМО)', 'amount' => intdiv($salary, 5)]];
        $accrued = array_sum(array_column($accruals, 'amount'));
        $withheld = array_sum(array_column($deductions, 'amount'));

        return [
            'month' => $month, 'currency' => 'KZT',
            'accruals' => $accruals, 'deductions' => $deductions,
            'accrued' => $accrued, 'withheld' => $withheld, 'to_pay' => $accrued - $withheld,
        ];
    }

    public function leaveBalance(User $user): array
    {
        return ['days' => 10 + $user->id % 15, 'as_of' => CarbonImmutable::today()->toDateString()];
    }
}
