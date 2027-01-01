<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use TCG\Voyager\Models\DataRow;
use TCG\Voyager\Models\DataType;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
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
            'training' => ['Учебный центр', []],
            'publisher' => ['Оператор публикаций', array_fill_keys([
                'news', 'news_posts', 'newspapers', 'stories', 'posts', 'announcements',
                'surveys', 'survey_questions', 'survey_question_options',
            ], self::ALL) + ['survey_answers' => self::VIEW]],
            'canteen' => ['Столовая', ['canteen_meals' => self::ALL, 'canteen_items' => self::ALL]],
        ];

        // Нужно до цикла: права выдаются ролям охраны труда и кадров
        Permission::firstOrCreate(['key' => 'browse_briefing'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_employee_requests'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_medical_checks'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_ppe'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_courses'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_sos'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_map_objects'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_production'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_contact_changes'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_employee_access'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_medical_exams'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_shift_check_ins'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_app_sections'], ['table_name' => null]);
        Permission::firstOrCreate(['key' => 'browse_exchange_log'], ['table_name' => null]);

        foreach ($roles as $name => [$title, $tables]) {
            $keys = ['browse_admin'];
            if ($name === 'publisher') {
                array_push($keys, 'browse_media', 'browse_map_objects');
            }
            if ($name === 'safety') {
                array_push($keys, 'browse_briefing', 'browse_medical_checks', 'browse_medical_exams', 'browse_ppe');
            }
            if ($name === 'training') {
                $keys[] = 'browse_courses';
            }
            if ($name === 'hr') {
                array_push($keys, 'browse_employee_requests', 'browse_contact_changes', 'browse_employee_access', 'browse_medical_exams', 'browse_shift_check_ins');
            }
            if ($name === 'dispatcher') {
                array_push($keys, 'browse_sos', 'browse_production');
            }
            foreach ($tables as $table => $actions) {
                foreach ($actions as $action) {
                    $keys[] = "{$action}_{$table}";
                }
            }
            $this->sync($name, $title, Permission::whereIn('key', $keys)->pluck('id')->all());
        }

        $this->fixUserForm();
        $this->addMenuItem('admin.sos', 'SOS', 'voyager-warning', 99, 'browse_sos');
        $this->addMenuItem('admin.audit', 'Журнал аудита', 'voyager-logbook', 100, 'browse_audit');
        $this->addMenuItem('admin.briefing', 'Инструктажи', 'voyager-certificate', 101, 'browse_briefing');
        $this->addMenuItem('admin.employee-requests', 'Заявки', 'voyager-documentation', 102, 'browse_employee_requests');
        $this->addMenuItem('admin.terminals', 'Терминалы', 'voyager-laptop', 103, 'browse_terminals');
        $this->addMenuItem('admin.medical-checks', 'Медосмотры', 'voyager-heart', 104, 'browse_medical_checks');
        $this->addMenuItem('admin.ppe', 'СИЗ', 'voyager-umbrella', 105, 'browse_ppe');
        $this->addMenuItem('admin.courses', 'Обучение', 'voyager-study', 106, 'browse_courses');
        $this->addMenuItem('admin.map-objects', 'Карта объектов', 'voyager-location', 107, 'browse_map_objects');
        $this->addMenuItem('admin.production', 'Суточная добыча', 'voyager-bar-chart', 108, 'browse_production');
        $this->addMenuItem('admin.contact-changes', 'Контакты', 'voyager-telephone', 109, 'browse_contact_changes');
        $this->addMenuItem('admin.employee-access', 'Доступ сотрудников', 'voyager-lock', 110, 'browse_employee_access');
        $this->addMenuItem('admin.medical-exams', 'Сроки медосмотров', 'voyager-calendar', 111, 'browse_medical_exams');
        $this->addMenuItem('admin.shift-check-ins', 'Начало смены', 'voyager-alarm-clock', 112, 'browse_shift_check_ins');
        $this->addMenuItem('admin.app-sections', 'Разделы приложения', 'voyager-phone', 113, 'browse_app_sections');
        $this->addMenuItem('admin.exchange-log', 'Журнал обменов', 'voyager-refresh', 114, 'browse_exchange_log');

        // Без этих прав в админке нет кнопок «Добавить» и «Изменить» у пользователей
        $admin = Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'Администратор']);
        $admin->permissions()->syncWithoutDetaching(
            Permission::whereIn('key', ['edit_users', 'add_users', 'browse_audit', 'browse_briefing', 'browse_employee_requests', 'browse_terminals', 'browse_medical_checks', 'browse_ppe', 'browse_courses', 'browse_sos', 'browse_map_objects', 'browse_production', 'browse_contact_changes', 'browse_employee_access', 'browse_medical_exams', 'browse_shift_check_ins', 'browse_app_sections', 'browse_exchange_log'])->pluck('id')->all()
        );

        // ИТ-служба: права администратора без инструментов разработчика
        $this->sync('it', 'ИТ-служба', $admin->permissions()->whereNotIn('key', [
            'browse_bread', 'browse_database', 'browse_compass',
        ])->pluck('permissions.id')->all());
    }

    private function addMenuItem(string $route, string $title, string $icon, int $order, string $permission): void
    {
        Permission::firstOrCreate(['key' => $permission], ['table_name' => null]);

        $menu = Menu::where('name', 'admin')->first();
        if ($menu) {
            MenuItem::firstOrCreate(
                ['menu_id' => $menu->id, 'route' => $route],
                ['title' => $title, 'url' => '', 'target' => '_self', 'icon_class' => $icon, 'order' => $order]
            );
        }
    }

    /** Форма пользователя Voyager падает с ошибкой 500, если этого поля нет */
    private function fixUserForm(): void
    {
        $users = DataType::where('slug', 'users')->first();
        if (! $users) {
            return;
        }

        // Этих полей нет в форме, и при сохранении Voyager записывает в них NULL
        DataRow::where('data_type_id', $users->id)
            ->whereIn('field', [
                'phone', 'employee_number', 'subdivision_id', 'user_hasone_subdivision_relationship',
            ])
            ->update(['edit' => 0]);

        DataRow::firstOrCreate(
            ['data_type_id' => $users->id, 'field' => 'user_belongstomany_role_relationship'],
            [
                'type' => 'relationship', 'display_name' => 'Дополнительные роли', 'required' => 0,
                'browse' => 0, 'read' => 1, 'edit' => 1, 'add' => 1, 'delete' => 0, 'order' => 11,
                'details' => [
                    'model' => Role::class, 'table' => 'roles', 'type' => 'belongsToMany',
                    'column' => 'id', 'key' => 'id', 'label' => 'display_name',
                    'pivot_table' => 'user_roles', 'pivot' => '1', 'taggable' => '0',
                ],
            ]
        );
    }

    private function sync(string $name, string $title, array $permissions): void
    {
        $role = Role::firstOrCreate(['name' => $name], ['display_name' => $title]);
        $role->permissions()->sync($permissions);
    }
}
