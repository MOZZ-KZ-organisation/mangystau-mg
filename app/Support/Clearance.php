<?php

namespace App\Support;

use App\Models\TerminalEvent;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Допуск к смене по предсменному осмотру. Действует последний осмотр */
class Clearance
{
    public const ALLOWED = 'allowed';
    public const DENIED = 'denied';
    /** Осмотра не было или он уже не действует */
    public const NONE = 'none';

    public const DECISIONS = [self::ALLOWED => 'Допущен', self::DENIED => 'Не допущен'];

    /** Осмотр до двух часов перед сменой и смена 12 часов */
    public const HOURS = 14;

    /** @return array{decision: string, checked_at: int, until: int}|null */
    public static function of(int $userId, DateTimeInterface $time): ?array
    {
        $check = self::activeAt($time)->where('user_id', $userId)->latest('scanned_at')->latest('id')->first();

        return $check ? self::describe($check) : null;
    }

    public static function statusOf(int $userId, DateTimeInterface $time): string
    {
        return self::of($userId, $time)['decision'] ?? self::NONE;
    }

    /** Действующие осмотры всех сотрудников: с ними КПП работает без связи */
    public static function all(): Collection
    {
        return self::activeAt(now())->orderBy('scanned_at')->orderBy('id')->get()->keyBy('user_id')->sortKeys()
            ->map(fn (TerminalEvent $check) => ['user_id' => $check->user_id] + self::describe($check))->values();
    }

    private static function activeAt(DateTimeInterface $time): Builder
    {
        $time = CarbonImmutable::instance($time);

        return TerminalEvent::whereNotNull('decision')->where('result', TerminalEvent::ACCEPTED)
            ->where('scanned_at', '>', $time->subHours(self::HOURS))
            // Часы телефонов могут немного расходиться
            ->where('scanned_at', '<=', $time->addSeconds(QrCode::MAX_AGE));
    }

    private static function describe(TerminalEvent $check): array
    {
        return [
            'decision' => $check->decision,
            'checked_at' => $check->scanned_at->getTimestamp(),
            'until' => $check->scanned_at->copy()->addHours(self::HOURS)->getTimestamp(),
        ];
    }
}
