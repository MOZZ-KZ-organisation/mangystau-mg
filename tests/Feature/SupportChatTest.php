<?php

namespace Tests\Feature;

use App\Http\Controllers\SupportThreadAdminController;
use App\Jobs\SendPush;
use App\Models\SupportThread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\DataType;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class SupportChatTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $name, string $role = 'user'): User
    {
        $user = User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => $name, 'email' => "$name@mmg.kz", 'password' => 'secret123',
        ]);
        $user->forceFill(['employee_number' => "n-$name"])->save();

        return $user;
    }

    private function operator(): User
    {
        $operator = $this->user('operator', 'support');
        foreach (['browse_admin', 'browse_support_threads', 'read_support_threads'] as $key) {
            $operator->role->permissions()->attach(Permission::firstOrCreate(['key' => $key]));
        }

        return $operator->fresh();
    }

    public function test_chat_appears_with_the_first_message(): void
    {
        Sanctum::actingAs($employee = $this->user('employee'));
        $this->getJson('/api/chats')->assertOk()->assertJsonPath('1.type', 'support')->assertJsonPath('1.unread', 0)->assertJsonPath('1.last_message_preview', null);
        $this->getJson('/api/support')->assertOk()->assertExactJson(['data' => []]);
        $this->assertDatabaseCount('support_threads', 0);

        $this->postJson('/api/support/message', ['body' => 'Не работает пропуск'])->assertCreated()->assertJsonPath('data.is_mine', true);
        $this->postJson('/api/support/message', ['body' => 'Ещё вопрос'])->assertCreated();
        $this->assertDatabaseCount('support_threads', 1);

        SupportThread::first()->messages()->create(['user_id' => $this->user('other')->id, 'body' => 'Ответ']);
        $this->getJson('/api/chats')->assertJsonPath('1.unread', 1)->assertJsonPath('1.last_message_preview', 'Ответ');
        $this->getJson('/api/support')->assertJsonCount(3, 'data')->assertJsonPath('data.2.is_mine', false);
        $this->getJson('/api/chats')->assertJsonPath('1.unread', 0);

        // Чужую переписку не видно
        Sanctum::actingAs($this->user('stranger'));
        $this->getJson('/api/support')->assertExactJson(['data' => []]);
    }

    public function test_answer_sends_push_without_its_text(): void
    {
        $employee = $this->user('employee');
        $thread = SupportThread::create(['user_id' => $employee->id]);
        DB::table('push_tokens')->insert(['user_id' => $employee->id, 'token' => 't', 'token_hash' => hash('sha256', 't'), 'platform' => 'ios', 'created_at' => now(), 'updated_at' => now()]);
        Queue::fake();
        $this->actingAs($this->operator())->post("/admin/support-threads/$thread->id/send", ['body' => 'Секретный ответ'])->assertRedirect();

        $this->assertDatabaseHas('support_messages', ['thread_id' => $thread->id, 'body' => 'Секретный ответ']);
        Queue::assertPushed(SendPush::class, 1);
        Queue::assertPushed(SendPush::class, fn ($job) => str_contains(serialize($job), 'supportChat') && !str_contains(serialize($job), 'Секретный'));
        $this->actingAs($employee)->post("/admin/support-threads/$thread->id/send", ['body' => 'x']);
        $this->assertDatabaseCount('support_messages', 1);
    }

    public function test_operator_sees_who_waits_for_an_answer(): void
    {
        $operator = $this->operator();
        $write = function (string $name, array $authors) use ($operator) {
            $user = $this->user($name);
            $thread = SupportThread::create(['user_id' => $user->id]);
            foreach ($authors as $author) {
                $thread->messages()->create(['user_id' => $author === 'operator' ? $operator->id : $user->id, 'body' => "text $name"]);
            }

            return $thread;
        };
        $write('empty', []);
        $write('first', ['self']);
        $write('answered', ['self', 'operator']);
        $write('again', ['self', 'operator', 'self']);
        $names = fn ($url) => $this->get($url)->assertOk()->viewData('threads')->map(fn ($t) => $t->user->name)->all();
        $this->actingAs($operator);

        $this->assertSame(['first', 'again'], $names('/admin/support-threads'));
        $this->assertSame(['again', 'answered', 'first'], $names('/admin/support-threads?show=all'));
        $this->assertSame(['answered'], $names('/admin/support-threads?show=all&number=n-answered'));
        $this->assertSame([], $names('/admin/support-threads?number=n-answered'));
        $this->get('/admin/support-threads?show=all')->assertSee('Ждут ответа (2)')->assertSee('Все (3)')->assertSee('Ответ: text answered');

        $this->actingAs($this->user('employee'))->get('/admin/support-threads')->assertStatus(302);
        $guard = $this->user('guard', 'guard');
        $guard->role->permissions()->attach(Permission::where('key', 'browse_admin')->first());
        $this->actingAs($guard->fresh())->get('/admin/support-threads')->assertForbidden();
    }

    /** На сервере Voyager добавляет такой же адрес из своей таблицы разделов */
    public function test_own_list_replaces_the_list_of_voyager(): void
    {
        DataType::create([
            'name' => 'support_threads', 'slug' => 'support-threads', 'display_name_singular' => 'a',
            'display_name_plural' => 'a', 'model_name' => 'App\\Models\\SupportThread',
        ]);
        Route::setRoutes(new RouteCollection);
        require base_path('routes/web.php');
        $compiled = Route::getRoutes()->toCompiledRouteCollection(app('router'), app());

        $list = $compiled->match(Request::create('/admin/support-threads'));
        $this->assertSame('voyager.support-threads.index', $list->getName());
        $this->assertSame(SupportThreadAdminController::class . '@index', $list->getActionName());
        $this->assertSame('voyager.support-threads.show', $compiled->match(Request::create('/admin/support-threads/1'))->getName());
    }
}
