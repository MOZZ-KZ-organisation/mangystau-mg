<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;

class NormalizePhones extends Command
{
    protected $signature = 'phones:normalize {--apply : Записать изменения, без этого только показать}';
    protected $description = 'Приводит телефоны сотрудников к виду 77001234567';

    public function handle(): int
    {
        $users = User::whereNotNull('phone')->orderBy('id')->get(['id', 'phone']);
        $owners = $users->groupBy(fn (User $u) => Phone::normalize($u->phone));
        $changes = [];
        $manual = [];

        foreach ($users as $user) {
            $phone = Phone::normalize($user->phone);
            if ($owners[$phone]->count() > 1) {
                $manual[] = [$user->id, $user->phone, 'такой же номер у другого сотрудника'];
            } elseif (! preg_match(Phone::PATTERN, $phone)) {
                $manual[] = [$user->id, $user->phone, 'номер не распознан'];
            } elseif (preg_match('/^77\d{8}$/', preg_replace('/\D/', '', $user->phone))) {
                // 7700123456 — это 77001234567 без последней цифры, а 7771234567 — целый номер
                $manual[] = [$user->id, $user->phone, 'возможно, обрезана последняя цифра'];
            } elseif ($phone !== $user->phone) {
                $changes[] = [$user, $user->phone, $phone];
            }
        }

        $this->table(['ID', 'Было', 'Станет'], array_map(fn ($c) => [$c[0]->id, $c[1], $c[2]], $changes));
        $this->table(['ID', 'Телефон', 'Проверить вручную'], $manual);

        if (! $this->option('apply')) {
            $this->info('Ничего не изменено. Чтобы записать, добавьте --apply.');

            return self::SUCCESS;
        }
        foreach ($changes as [$user, , $phone]) {
            $user->update(['phone' => $phone]);
        }
        $this->info('Изменено: ' . count($changes));

        return self::SUCCESS;
    }
}
