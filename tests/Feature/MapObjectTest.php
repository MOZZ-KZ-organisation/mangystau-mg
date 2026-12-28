<?php

namespace Tests\Feature;

use App\Models\MapObject;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Menu;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class MapObjectTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['type' => 'gate', 'name_ru' => 'КПП-1', 'name_kz' => '1-БӨП', 'coordinates' => '43.651234, 51.172345', 'phone' => '+7 (7292) 00-00-00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function user(string $role): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $role, 'email' => "$role@example.test", 'password' => 'secret123',
        ]);
    }

    private function seedRoles(): void
    {
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
    }

    public function test_employee_sees_only_active_objects(): void
    {
        $this->getJson('/api/map-objects')->assertUnauthorized();
        $make = fn (string $name, bool $active) => MapObject::create(['type' => 'office', 'name_ru' => $name, 'name_kz' => "$name қаз", 'latitude' => 43.651234, 'longitude' => 51.172345, 'is_active' => $active]);
        $second = $make('Склад', true);
        $first = $make('Офис', true);
        $make('Старый офис', false);

        Sanctum::actingAs($this->user('user'));
        $data = $this->getJson('/api/map-objects')->assertOk()->json('data');
        $this->assertSame([$first->id, $second->id], array_column($data, 'id'));
        $this->assertSame(['id' => $first->id, 'type' => 'office', 'name_ru' => 'Офис', 'name_kz' => 'Офис қаз', 'description_ru' => null,
            'description_kz' => null, 'phone' => null, 'latitude' => 43.651234, 'longitude' => 51.172345], $data[0]);
    }

    public function test_publisher_adds_edits_and_hides(): void
    {
        $this->seedRoles();
        $this->actingAs($this->user('publisher'))->get('/admin/map_objects')->assertOk()->assertSee('Объектов пока нет');
        $this->post('/admin/map_objects', self::FORM)->assertSessionHasNoErrors()->assertRedirect(route('admin.map-objects'));
        $object = MapObject::firstOrFail();
        $this->assertSame([43.651234, 51.172345], [$object->latitude, $object->longitude]);

        $this->get("/admin/map_objects/$object->id")->assertOk()->assertSee('43.651234, 51.172345');
        $this->post("/admin/map_objects/$object->id", ['name_ru' => 'КПП-2', 'coordinates' => '43.7;51.2', 'phone' => null] + self::FORM)->assertSessionHasNoErrors();
        $object->refresh();
        $this->assertSame(['КПП-2', null, 43.7, 51.2], [$object->name_ru, $object->phone, $object->latitude, $object->longitude]);

        $this->post("/admin/map_objects/$object->id/toggle");
        $this->assertFalse($object->refresh()->is_active);
        $this->get('/admin/map_objects')->assertSee('Вернуть');
        $this->post("/admin/map_objects/$object->id/toggle");
        $this->assertTrue($object->refresh()->is_active);
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->seedRoles();
        $this->actingAs($this->user('it'));
        $bad = [
            ['type' => 'нет'], ['name_kz' => ''], ['phone' => 'позвоните'], ['description_ru' => 'Только на русском'],
            ['coordinates' => 'Актау'], ['coordinates' => '43.65'], ['coordinates' => '43,65, 51,17'],
            // Перепутаны местами
            ['coordinates' => '51.172345, 43.651234'],
        ];
        foreach ($bad as $value) {
            $field = array_key_first($value) === 'description_ru' ? 'description_kz' : array_key_first($value);
            $this->post('/admin/map_objects', $value + self::FORM)->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('map_objects', 0);
    }

    public function test_other_roles_have_no_access(): void
    {
        $this->seedRoles();
        $object = MapObject::create(['type' => 'office', 'name_ru' => 'Офис', 'name_kz' => 'Кеңсе', 'latitude' => 43.6, 'longitude' => 51.1]);
        $this->actingAs($this->user('hr'));
        $this->get('/admin/map_objects')->assertForbidden();
        $this->get("/admin/map_objects/$object->id")->assertForbidden();
        $this->post('/admin/map_objects', self::FORM)->assertForbidden();
        $this->post("/admin/map_objects/$object->id", self::FORM)->assertForbidden();
        $this->post("/admin/map_objects/$object->id/toggle")->assertForbidden();
        $this->assertDatabaseCount('map_objects', 1);
        $this->assertTrue($object->refresh()->is_active);
    }

    public function test_migration_can_be_repeated_and_keeps_other_rights(): void
    {
        $role = Role::firstOrCreate(['name' => 'publisher'], ['display_name' => 'P']);
        $other = Permission::firstOrCreate(['key' => 'browse_media'], ['table_name' => null]);
        $role->permissions()->attach($other);
        Menu::firstOrCreate(['name' => 'admin']);
        $migration = require database_path('migrations/2027_01_01_000000_create_map_objects_table.php');
        $migration->up();
        $migration->up();
        $this->assertEqualsCanonicalizing(['browse_media', 'browse_map_objects'], $role->permissions()->pluck('key')->all());
        $this->assertSame(1, MenuItem::where('route', 'admin.map-objects')->count());
    }
}
