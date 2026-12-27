<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Учебный курс: материал и тест */
class Course extends Model
{
    /** Чтобы ответы нельзя было подобрать перебором */
    public const ATTEMPTS_PER_DAY = 5;

    /** За сколько дней до окончания срока можно пройти тест заново */
    public const RENEW_DAYS = 14;

    protected $guarded = [];
    protected $casts = [
        'pass_percent' => 'integer', 'valid_days' => 'integer', 'for_all' => 'boolean', 'is_active' => 'boolean',
    ];

    /** Курсы, которые сотрудник видит в приложении */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where('is_active', true)->where(fn ($q) => $q->where('for_all', true)
            ->orWhereHas('users', fn ($q) => $q->whereKey($user->id)));
    }

    public function questions()
    {
        return $this->hasMany(CourseQuestion::class)->orderBy('id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function attempts()
    {
        return $this->hasMany(CourseAttempt::class);
    }

    public function isPassed(int $correct, int $total): bool
    {
        return $total > 0 && $correct * 100 >= $this->pass_percent * $total;
    }

    /** pending — не сдан, expired — срок истёк, passed — действует */
    public static function statusFor(?CourseAttempt $lastPassed): string
    {
        return match (true) {
            ! $lastPassed => 'pending',
            (bool) $lastPassed->expires_at?->isPast() => 'expired',
            default => 'passed',
        };
    }

    public static function canTake(?CourseAttempt $lastPassed): bool
    {
        return self::statusFor($lastPassed) !== 'passed'
            || (bool) $lastPassed->expires_at?->lte(now()->addDays(self::RENEW_DAYS));
    }
}
