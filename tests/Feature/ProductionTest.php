<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ProductionRecord;
use App\Models\ProductionSite;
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

class ProductionTest extends TestCase
{
    use RefreshDatabase;

    private const DAY = '2026-12-10';

    private ProductionSite $first;
    private ProductionSite $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->travelTo('2026-12-20 09:00:00');
        $this->first = ProductionSite::create(['name_ru' => 'Объект А', 'name_kz' => 'А нысаны']);
        $this->second = ProductionSite::create(['name_ru' => 'Объект Б', 'name_kz' => 'Б нысаны']);
    }

    private function user(string $role): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $role, 'email' => "$role@example.test", 'password' => 'secret123',
        ]);
    }

    private function signIn(string $role): void
    {
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);
        $this->actingAs($this->user($role));
    }

    private function save(array $fact, array $plan = [], string $date = self::DAY)
    {
        $ids = [$this->first->id, $this->second->id];

        return $this->post('/admin/production', ['date' => $date, 'fact' => array_combine($ids, $fact), 'plan' => $plan ? array_combine($ids, $plan) : []]);
    }

    private function record(ProductionSite $site, string $date, float $fact, ?float $plan = null): void
    {
        ProductionRecord::create(['production_site_id' => $site->id, 'date' => $date, 'oil_fact' => $fact, 'oil_plan' => $plan]);
    }

    public function test_employee_sees_thirty_days_with_totals(): void
    {
        $this->getJson('/api/production')->assertUnauthorized();
        Sanctum::actingAs($this->user('user'));
        $this->getJson('/api/production')->assertOk()->assertExactJson(['data' => []]);

        $this->record($this->second, '2026-12-10', 100.1, 90);
        $this->record($this->first, '2026-12-10', 200.2, 210.5);
        $this->record($this->first, '2026-12-09', 150, 140);
        $this->record($this->second, '2026-12-09', 50);
        $this->record($this->first, '2026-11-11', 1);
        $this->record($this->first, '2026-11-10', 1);
        // Убранный из ввода объект остаётся в прошлых днях
        $this->second->update(['is_active' => false]);

        $data = $this->getJson('/api/production')->assertOk()->json('data');
        $this->assertSame(['2026-11-11', '2026-12-09', '2026-12-10'], array_column($data, 'date'));
        $this->assertNull($data[1]['oil_plan']);
        $this->assertEquals(200, $data[1]['oil_fact']);
        $this->assertEquals(['date' => '2026-12-10', 'oil_fact' => 300.3, 'oil_plan' => 300.5, 'sites' => [
            ['name_ru' => 'Объект А', 'name_kz' => 'А нысаны', 'oil_fact' => 200.2, 'oil_plan' => 210.5],
            ['name_ru' => 'Объект Б', 'name_kz' => 'Б нысаны', 'oil_fact' => 100.1, 'oil_plan' => 90],
        ]], $data[2]);
    }

    public function test_dispatcher_enters_corrects_and_deletes_a_day(): void
    {
        $this->signIn('dispatcher');
        $this->get('/admin/production')->assertOk()->assertSee('Нефть за 19.12.2026')->assertSee('Данных пока нет');
        $this->save(['8 500,5', '0'], ['8600', ''])->assertSessionHasNoErrors()->assertRedirect(route('admin.production', ['date' => self::DAY]));
        $this->assertSame([[8500.5, 8600.0], [0.0, null]], ProductionRecord::orderBy('production_site_id')->get()->map(fn ($r) => [$r->oil_fact, $r->oil_plan])->all());
        $this->get('/admin/production?date=' . self::DAY)->assertOk()->assertSee('value="8 500,5"', false)->assertSee('value="8 600"', false)->assertSee('не у всех объектов');

        // Значения из открытой формы сохраняются обратно без изменений
        $this->save(['8 500,5', '12.25'], ['8 600', '10'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('production_records', 2);
        $this->assertSame([8500.5, 12.25], ProductionRecord::orderBy('production_site_id')->pluck('oil_fact')->all());

        $this->save(['1', '2'], [], '2026-12-11')->assertSessionHasNoErrors();
        $this->post('/admin/production/delete', ['date' => self::DAY])->assertSessionHasNoErrors();
        $this->assertSame(['2026-12-11'], ProductionRecord::distinct()->pluck('date')->all());
        $this->assertSame(2, AuditLog::where('action', 'deleted')->where('subject', 'like', 'ProductionRecord:%')->count());
    }

    public function test_wrong_values_are_refused(): void
    {
        $this->signIn('dispatcher');
        foreach (['', '-5', 'много', '8,500', '1234567', '8500 т'] as $bad) {
            $this->save(['100', $bad])->assertSessionHasErrors("fact.{$this->second->id}");
        }
        $this->save(['100', '100'], ['много', ''])->assertSessionHasErrors("fact.{$this->first->id}");
        foreach (['2026-12-21', '10.12.2026', ''] as $date) {
            $this->save(['100', '100'], [], $date)->assertSessionHasErrors('date');
        }
        $this->post('/admin/production', ['date' => self::DAY, 'fact' => 'x'])->assertSessionHasErrors();
        $this->assertDatabaseCount('production_records', 0);
    }

    public function test_sites_change_without_breaking_past_days(): void
    {
        $this->signIn('it');
        $this->record($this->first, self::DAY, 10);
        $this->post("/admin/production/sites/{$this->first->id}/toggle");
        $this->assertFalse($this->first->refresh()->is_active);
        $this->get('/admin/production')->assertDontSee("fact[{$this->first->id}]", false);
        $this->get('/admin/production?date=' . self::DAY)->assertSee("fact[{$this->first->id}]", false);
        // Второго объекта в тот день ещё не было, поэтому он не обязателен
        $this->save(['11', ''])->assertSessionHasNoErrors();
        $this->assertSame([11.0], ProductionRecord::pluck('oil_fact')->all());

        $this->post('/admin/production/sites', ['name_ru' => 'Объект А', 'name_kz' => 'Басқа'])->assertSessionHasErrors('name_ru');
        $this->post('/admin/production/sites', ['name_ru' => 'Объект В', 'name_kz' => ''])->assertSessionHasErrors('name_kz');
        $this->post('/admin/production/sites', ['name_ru' => 'Объект В', 'name_kz' => 'В нысаны'])->assertSessionHasNoErrors();
        $this->post("/admin/production/sites/{$this->second->id}", ['name_ru' => 'Объект Б', 'name_kz' => 'Б алаңы'])->assertSessionHasNoErrors();
        $this->assertSame('Б алаңы', $this->second->refresh()->name_kz);
    }

    public function test_other_roles_have_no_access(): void
    {
        $this->signIn('publisher');
        $this->record($this->first, self::DAY, 10);
        $this->get('/admin/production')->assertForbidden();
        $this->save(['1', '1'])->assertForbidden();
        $this->post('/admin/production/delete', ['date' => self::DAY])->assertForbidden();
        $this->post('/admin/production/sites', ['name_ru' => 'Ж', 'name_kz' => 'Ж'])->assertForbidden();
        $this->post("/admin/production/sites/{$this->first->id}", ['name_ru' => 'Ж', 'name_kz' => 'Ж'])->assertForbidden();
        $this->post("/admin/production/sites/{$this->first->id}/toggle")->assertForbidden();
        $this->assertDatabaseCount('production_records', 1);
        $this->assertDatabaseCount('production_sites', 2);
    }

    public function test_migration_can_be_repeated_and_keeps_other_rights(): void
    {
        $role = Role::firstOrCreate(['name' => 'dispatcher'], ['display_name' => 'D']);
        $role->permissions()->attach(Permission::firstOrCreate(['key' => 'browse_sos'], ['table_name' => null]));
        Menu::firstOrCreate(['name' => 'admin']);
        $migration = require database_path('migrations/2027_01_02_000000_create_production_tables.php');
        $migration->up();
        $migration->up();
        $this->assertEqualsCanonicalizing(['browse_sos', 'browse_production'], $role->permissions()->pluck('key')->all());
        $this->assertSame(1, MenuItem::where('route', 'admin.production')->count());
    }
}
