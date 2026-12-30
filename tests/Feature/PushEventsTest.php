<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\SosSignal;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\Integrations\Push;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

/** Кому и какие уведомления уходят */
class PushEventsTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<array{0: list<int>, 1: string, 2: ?string}> кому, заголовок, раздел */
    private array $sent = [];
    private User $boss;
    private User $worker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->mock(Push::class)->shouldReceive('sendTo')->andReturnUsing(function (Collection $tokens, array $title, array $body, ?string $route) {
            $this->assertNotEmpty($title['kz']);
            $this->assertNotEmpty($body['kz']);
            $this->sent[] = [$tokens->pluck('user_id')->sort()->values()->map(fn ($id) => (int) $id)->all(), $title['ru'], $route];

            return $tokens->count();
        });
        $this->boss = $this->user('boss');
        $this->worker = $this->user('worker', $this->boss);
        $this->phone($this->boss);
        $this->phone($this->worker);
    }

    private function user(string $name, ?User $manager = null): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => 'user'], ['display_name' => 'U'])->id, 'manager_id' => $manager?->id,
            'name' => $name, 'email' => "$name@example.test", 'employee_number' => $name, 'password' => 'secret123',
        ]);
    }

    private function phone(User $user, array $data = []): void
    {
        $token = Str::random();
        DB::table('push_tokens')->insert($data + ['user_id' => $user->id, 'token' => $token, 'token_hash' => hash('sha256', $token), 'platform' => 'ios']);
    }

    private function signInToAdmin(string ...$permissions): void
    {
        $role = Role::firstOrCreate(['name' => 'staff'], ['display_name' => 'S']);
        foreach (['browse_admin', ...$permissions] as $key) {
            $role->permissions()->attach(Permission::firstOrCreate(['key' => $key], ['table_name' => null]));
        }
        $staff = $this->user('staff');
        $staff->forceFill(['role_id' => $role->id])->save();
        $this->actingAs($staff->fresh());
    }

    public function test_requests_notify_the_manager_and_then_the_employee(): void
    {
        Sanctum::actingAs($this->worker->fresh());
        $data = ['client_key' => 'a', 'type' => 'certificate', 'certificate_type' => 'employment'];
        $id = $this->postJson('/api/requests', $data)->assertCreated()->json('data.id');
        // Повтор из-за плохой связи не присылает второе уведомление
        $this->postJson('/api/requests', $data);
        $this->assertSame([[[$this->boss->id], 'Новая заявка', 'requests']], $this->sent);

        Sanctum::actingAs($this->boss->fresh());
        $this->postJson("/api/requests/$id/decision", ['status' => 'approved'])->assertOk();
        $this->postJson("/api/requests/$id/decision", ['status' => 'approved'])->assertConflict();
        $this->assertSame([[$this->worker->id], 'Есть решение по заявке', 'requests'], $this->sent[1]);
        $this->assertCount(2, $this->sent);
    }

    public function test_own_cancellation_sends_nothing(): void
    {
        Sanctum::actingAs($this->worker->fresh());
        $id = $this->postJson('/api/requests', ['client_key' => 'a', 'type' => 'certificate', 'certificate_type' => 'employment'])->json('data.id');
        $this->sent = [];
        $this->postJson("/api/requests/$id/cancel")->assertOk();
        $this->assertSame([], $this->sent);
    }

    public function test_course_notifies_each_employee_once(): void
    {
        $this->signInToAdmin('browse_courses');
        $course = Course::create(['title_ru' => 'Курс', 'title_kz' => 'Курс', 'content_ru' => 'т', 'content_kz' => 'т', 'pass_percent' => 80, 'for_all' => false]);
        $course->questions()->create(['text_ru' => '?', 'text_kz' => '?', 'options' => [], 'correct' => 0]);
        $course->users()->attach($this->worker);
        $this->post("/admin/courses/$course->id/assign", ['numbers' => 'worker']);
        $this->assertSame([], $this->sent, 'Курс ещё скрыт');

        $this->post("/admin/courses/$course->id/toggle");
        $this->post("/admin/courses/$course->id/assign", ['numbers' => 'worker boss']);
        $this->post("/admin/courses/$course->id/toggle");
        $this->post("/admin/courses/$course->id/toggle");
        $this->assertSame([[[$this->worker->id], 'Новый курс', 'courses'], [[$this->boss->id], 'Новый курс', 'courses']], $this->sent);
    }

    public function test_everyone_gets_announcements_and_briefings(): void
    {
        $everyone = [$this->boss->id, $this->worker->id];
        Announcement::create(['title_ru' => 'О', 'title_kz' => 'Х', 'body_ru' => 'т', 'body_kz' => 'т'])->update(['title_ru' => 'О2']);
        $this->signInToAdmin('browse_briefing');
        $this->post('/admin/briefing', ['title_ru' => 'И', 'title_kz' => 'Н', 'content_ru' => 'т', 'content_kz' => 'т'])->assertSessionHasNoErrors();
        $this->assertSame([[$everyone, 'Новое объявление', 'announcements'], [$everyone, 'Новый инструктаж', 'briefings']], $this->sent);
    }

    public function test_accepted_sos_notifies_only_the_sender_once(): void
    {
        $this->signInToAdmin('browse_sos');
        $sos = SosSignal::create(['user_id' => $this->worker->id, 'client_id' => (string) Str::uuid()]);
        $this->post("/admin/sos/$sos->id/accept");
        $this->post("/admin/sos/$sos->id/accept");
        $this->assertSame([[[$this->worker->id], 'Диспетчер принял сигнал', 'sos']], $this->sent);
    }

    public function test_a_failure_does_not_break_the_request(): void
    {
        $this->mock(Push::class)->shouldReceive('sendTo')->andThrow(new \RuntimeException('Файл ключа Firebase не найден'));
        Sanctum::actingAs($this->worker->fresh());
        $this->postJson('/api/requests', ['client_key' => 'a', 'type' => 'certificate', 'certificate_type' => 'employment'])->assertCreated();
        $this->assertDatabaseCount('employee_requests', 1);
    }

    public function test_many_phones_are_split_into_parts(): void
    {
        for ($i = 0; $i < 250; $i++) {
            $this->phone($this->worker);
        }
        Announcement::create(['title_ru' => 'О', 'title_kz' => 'Х', 'body_ru' => 'т', 'body_kz' => 'т']);
        $this->assertSame([200, 52], array_map(fn (array $s) => count($s[0]), $this->sent));
    }

    public function test_lost_phone_stops_getting_pushes(): void
    {
        $sign = function (): array {
            $device = UserDevice::create(['id' => (string) Str::uuid(), 'user_id' => $this->worker->id, 'secret_hash' => 'x', 'pin_hash' => 'x']);
            $headers = ['Authorization' => 'Bearer ' . $device->issueToken($this->worker)];
            app('auth')->forgetGuards();
            $this->postJson('/api/push-token', ['token' => "push-$device->id", 'platform' => 'ios', 'locale' => 'kz'], $headers)->assertOk();

            return [$device, $headers];
        };
        [$lost] = $sign();
        [$kept] = $sign();
        $this->assertDatabaseHas('push_tokens', ['device_id' => $kept->id, 'locale' => 'kz', 'user_id' => $this->worker->id]);
        $lost->revoke();
        $this->assertDatabaseMissing('push_tokens', ['device_id' => $lost->id]);
        $this->assertDatabaseHas('push_tokens', ['device_id' => $kept->id]);
        // Телефон без привязки к устройству не задет
        $this->assertDatabaseCount('push_tokens', 3);
    }
}
