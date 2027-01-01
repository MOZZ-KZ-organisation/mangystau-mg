<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Разделы приложения, которые ИТ-администратор открывает и закрывает ролям (раздел 6 ТЗ).
 * В базе только закрытые, поэтому новые роли и разделы сначала открыты.
 * SOS, пропуск, охрана труда, поддержка и профиль нужны каждому: их закрыть нельзя.
 */
class AppSections
{
    /** Ключи знает приложение: менять их нельзя */
    public const ALL = [
        'work_schedule' => 'График и табель, начало смены',
        'requests' => 'Заявки',
        'payroll' => 'Зарплата и отпуск',
        'edo' => 'Документы на ознакомление',
        'news' => 'Новости',
        'announcements' => 'Объявления',
        'documentation' => 'Документация',
        'surveys' => 'Опросы',
        'courses' => 'Обучение',
        'map_objects' => 'Карта объектов',
        'production' => 'Суточная добыча',
        'social' => 'Социальная политика',
        'gallery' => 'Фото-галерея',
        'blog' => 'Блог правления',
        'newspaper' => 'Корпоративная газета',
        'discounts' => 'Корпоративные скидки',
        'vacancies' => 'Вакансии',
        'council' => 'Совет молодых специалистов',
    ];

    /** Уведомление открывает раздел приложения. О закрытом разделе сотруднику не пишем */
    private const PUSH_ROUTES = ['announcements' => 'announcements', 'courses' => 'courses', 'requests' => 'requests'];

    /** @return string[] Раздел закрыт, если он закрыт во всех ролях сотрудника */
    public static function hiddenFor(User $user): array
    {
        $roles = $user->roles()->pluck('roles.id')->push($user->role_id)->unique();

        return DB::table('role_hidden_sections')->whereIn('role_id', $roles)->get()->groupBy('section')
            ->filter(fn ($rows) => $rows->count() === $roles->count())->keys()
            ->intersect(array_keys(self::ALL))->values()->all();
    }

    /** Кому не отправлять уведомление; null — ограничений нет */
    public static function usersWithoutPush(string $route): ?Builder
    {
        $section = self::PUSH_ROUTES[$route] ?? null;
        $closed = $section ? DB::table('role_hidden_sections')->where('section', $section)->pluck('role_id') : collect();
        if ($closed->isEmpty()) {
            return null;
        }

        return User::query()->select('id')
            ->whereIn('role_id', $closed)
            ->whereDoesntHave('roles', fn (Builder $q) => $q->whereNotIn('roles.id', $closed));
    }
}
