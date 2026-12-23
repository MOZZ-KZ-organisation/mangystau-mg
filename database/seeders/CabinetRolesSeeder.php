<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;

/**
 * Роли кабинетов из раздела 2 ТЗ. Кабинет сотрудника — это существующая роль user.
 * Можно запускать повторно: права этих ролей приводятся к списку ниже.
 */
class CabinetRolesSeeder extends Seeder
{
    private const ALL = ['browse', 'read', 'edit', 'add', 'delete'];
    private const VIEW = ['browse', 'read'];

    public function run(): void
    {
        $roles = [
            'hr' => ['Кадры', [
                'users' => self::VIEW, 'subdivisions' => self::VIEW,
                'job_vacancies' => self::ALL, 'job_responses' => self::ALL,
            ]],
            'dispatcher' => ['Диспетчер', ['alerts' => self::ALL]],
            'safety' => ['Охрана труда', ['labor_protection_sections' => self::ALL]],
            'support' => ['Служба поддержки', ['support_threads' => self::VIEW, 'users' => self::VIEW]],
            // Разделы обучения ещё не сделаны
            'training' => ['Учебный центр', []],
            'publisher' => ['Оператор публикаций', array_fill_keys([
                'news', 'news_posts', 'newspapers', 'stories', 'posts', 'announcements',
                'surveys', 'survey_questions', 'survey_question_options',
            ], self::ALL) + ['survey_answers' => self::VIEW]],
            'canteen' => ['Столовая', ['canteen_meals' => self::ALL, 'canteen_items' => self::ALL]],
        ];

        foreach ($roles as $name => [$title, $tables]) {
            $keys = ['browse_admin'];
            if ($name === 'publisher') {
                $keys[] = 'browse_media';
            }
            foreach ($tables as $table => $actions) {
                foreach ($actions as $action) {
                    $keys[] = "{$action}_{$table}";
                }
            }
            $this->sync($name, $title, Permission::whereIn('key', $keys)->pluck('id')->all());
        }

        // ИТ-служба: всё, кроме инструментов разработчика
        $this->sync('it', 'ИТ-служба', Permission::whereNotIn('key', [
            'browse_bread', 'browse_database', 'browse_compass',
        ])->pluck('id')->all());
    }

    private function sync(string $name, string $title, array $permissions): void
    {
        $role = Role::firstOrCreate(['name' => $name], ['display_name' => $title]);
        $role->permissions()->sync($permissions);
    }
}
