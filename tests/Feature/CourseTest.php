<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseAttempt;
use App\Models\User;
use Database\Seeders\CabinetRolesSeeder;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use TCG\Voyager\Models\MenuItem;
use TCG\Voyager\Models\Permission;
use TCG\Voyager\Models\Role;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-01 09:00');
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Storage::fake('local');
    }

    private function user(string $number, string $role = 'user'): User
    {
        return User::forceCreate([
            'role_id' => Role::firstOrCreate(['name' => $role], ['display_name' => $role])->id,
            'name' => "Имя $number", 'email' => "$number@mmg.kz", 'password' => 'secret123', 'employee_number' => $number,
        ]);
    }

    private function trainer(): User
    {
        Role::firstOrCreate(['name' => 'admin'], ['display_name' => 'A'])->permissions()
            ->attach(Permission::firstOrCreate(['key' => 'browse_admin'], ['table_name' => null]));
        $this->seed(CabinetRolesSeeder::class);

        return $this->user('trainer', 'training');
    }

    /** Курс из пяти вопросов, верный ответ всегда второй */
    private function course(array $fields = []): Course
    {
        $course = Course::create($fields + [
            'title_ru' => 'Газ', 'title_kz' => 'Газ қаз', 'content_ru' => 'Текст', 'content_kz' => 'Мәтін',
            'pass_percent' => 80, 'valid_days' => 30, 'for_all' => true, 'is_active' => true,
        ]);
        foreach (range(1, 5) as $n) {
            $course->questions()->create(['text_ru' => "В$n", 'text_kz' => "С$n", 'options' => [['ru' => 'а', 'kz' => 'ә'], ['ru' => 'б', 'kz' => 'б']], 'correct' => 1]);
        }

        return $course;
    }

    private function send(Course $course, int $correct)
    {
        $answers = $course->questions()->pluck('id')->mapWithKeys(fn ($id, $i) => [$id => $i < $correct ? 1 : 0])->all();

        return $this->postJson("/api/courses/{$course->id}/attempts", ['answers' => $answers]);
    }

    public function test_employee_sees_only_own_courses_without_correct_answers(): void
    {
        $this->getJson('/api/courses')->assertUnauthorized();
        $me = $this->user('100');
        $all = $this->course();
        $mine = $this->course(['for_all' => false]);
        $mine->users()->attach($me);
        $foreign = $this->course(['for_all' => false]);
        $foreign->users()->attach($this->user('101'));
        $hidden = $this->course(['is_active' => false]);

        Sanctum::actingAs($me);
        $response = $this->getJson('/api/courses')->assertOk();
        $this->assertSame([$mine->id, $all->id], $response->json('data.*.id'));
        $response->assertJsonPath('data.0.status', 'pending')->assertJsonPath('data.0.can_take', true)
            ->assertJsonPath('data.0.attempts_left', 5)->assertJsonPath('data.0.file_ru', null)
            ->assertJsonPath('data.0.questions.0.options.1', ['ru' => 'б', 'kz' => 'б']);
        $this->assertStringNotContainsString('"correct"', $response->getContent());
        foreach ([$foreign, $hidden] as $course) {
            $this->send($course, 5)->assertNotFound();
            $this->getJson("/api/courses/{$course->id}/file")->assertNotFound();
        }
    }

    public function test_passing_and_renewal(): void
    {
        $course = $this->course();
        Sanctum::actingAs($this->user('100'));
        $this->send($course, 3)->assertOk()->assertExactJson(['data' => ['is_passed' => false, 'correct' => 3, 'total' => 5, 'attempts_left' => 4]]);
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'pending')->assertJsonPath('data.0.attempts_left', 4);
        // Ровно 80 %
        $this->send($course, 4)->assertOk()->assertJsonPath('data.is_passed', true);
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'passed')->assertJsonPath('data.0.can_take', false)
            ->assertJsonPath('data.0.expires_at', now()->addDays(30)->toIso8601String());
        $this->send($course, 5)->assertConflict()->assertJsonPath('message', 'COURSE_PASSED');

        $this->travelTo('2026-12-18 09:00');
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'passed')->assertJsonPath('data.0.can_take', true);
        // Неудачная попытка продлить не отменяет действующий результат
        $this->send($course, 0)->assertJsonPath('data.is_passed', false);
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'passed');
        $this->travelTo('2027-01-01 09:00');
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'expired');
        $this->send($course, 5)->assertOk();
        $this->getJson('/api/courses')->assertJsonPath('data.0.status', 'passed')
            ->assertJsonPath('data.0.expires_at', now()->addDays(30)->toIso8601String());
    }

    public function test_attempts_are_limited_per_day(): void
    {
        $course = $this->course();
        $other = $this->course();
        Sanctum::actingAs($this->user('100'));
        foreach (range(1, 5) as $n) {
            $this->send($course, 0)->assertOk();
        }
        $this->send($course, 5)->assertConflict()->assertJsonPath('message', 'ATTEMPTS_EXHAUSTED');
        $this->assertSame(5, CourseAttempt::count());
        $this->send($other, 5)->assertOk();
        $this->travelTo('2026-12-02 00:01');
        $this->send($course, 5)->assertOk()->assertJsonPath('data.is_passed', true);
    }

    public function test_answers_must_match_the_current_questions(): void
    {
        $course = $this->course();
        Sanctum::actingAs($this->user('100'));
        $ids = $course->questions()->pluck('id');
        $url = "/api/courses/{$course->id}/attempts";
        $this->postJson($url, [])->assertUnprocessable();
        $this->postJson($url, ['answers' => [$ids[0] => 'да']])->assertUnprocessable();
        $this->postJson($url, ['answers' => [$ids[0] => 1]])->assertConflict()->assertJsonPath('message', 'COURSE_CHANGED');
        $this->postJson($url, ['answers' => $ids->mapWithKeys(fn ($id) => [$id => 1])->all() + [999 => 1]])->assertConflict();
        $this->assertDatabaseCount('course_attempts', 0);
    }

    public function test_trainer_builds_a_course(): void
    {
        $this->actingAs($this->trainer())->get('/admin/courses')->assertOk()->assertSee('Курсов пока нет');
        $form = ['title_ru' => 'Газ', 'title_kz' => 'Газ қаз', 'content_ru' => 'Т', 'content_kz' => 'М', 'pass_percent' => 80];
        $this->post('/admin/courses', ['file_ru' => UploadedFile::fake()->create('a.exe', 10)] + $form)->assertSessionHasErrors('file_ru');
        $this->post('/admin/courses', ['file_ru' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')] + $form)->assertSessionHasNoErrors();
        $course = Course::firstOrFail();
        $url = "/admin/courses/{$course->id}";
        $this->assertFalse($course->is_active);
        Storage::disk('local')->assertExists($course->file_ru);
        $this->post("$url/toggle")->assertSessionHasErrors();
        $this->assertFalse($course->fresh()->is_active);

        $option = fn ($ru, $kz) => compact('ru', 'kz');
        $question = ['text_ru' => 'Вопрос', 'text_kz' => 'Сұрақ', 'correct' => 2, 'options' => [$option('а', 'ә'), $option('', ''), $option('б', 'б')]];
        foreach ([['correct' => 1], ['correct' => null], ['options' => [2 => $option('б', 'б')]], ['options' => [$option('а', ''), $option('б', 'б'), $option('в', 'в')]]] as $bad) {
            $this->post("$url/questions", $bad + $question)->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('course_questions', 0);
        $this->post("$url/questions", $question)->assertSessionHasNoErrors();
        // Пустая строка между вариантами не сбивает верный ответ
        $this->assertSame([1, 2], [$course->questions[0]->correct, count($course->questions[0]->options)]);
        $this->post("$url/toggle")->assertSessionHasNoErrors();
        $this->assertTrue($course->fresh()->is_active);
        $this->post("$url/questions", $question)->assertSessionHasErrors();
        $this->post("$url/questions/{$course->questions[0]->id}/delete")->assertSessionHasErrors();
        $this->assertDatabaseCount('course_questions', 1);

        // Без нового файла старый остаётся, новый его заменяет
        $old = $course->file_ru;
        $this->post($url, ['title_ru' => 'Газ 2'] + $form)->assertSessionHasNoErrors();
        $this->assertSame([$old, 'Газ 2'], [$course->fresh()->file_ru, $course->fresh()->title_ru]);
        $this->post($url, ['file_ru' => UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')] + $form);
        Storage::disk('local')->assertMissing($old)->assertExists($course->fresh()->file_ru);
    }

    public function test_assignment_and_report(): void
    {
        $trainer = $this->trainer();
        $course = $this->course(['for_all' => false]);
        $good = $this->user('100');
        $bad = $this->user('101');
        $this->user('102');
        $url = "/admin/courses/{$course->id}";
        $this->actingAs($trainer)->post("$url/assign", ['numbers' => '100, 999'])->assertSessionHasErrors();
        $this->assertDatabaseCount('course_user', 0);
        $this->post("$url/assign", ['numbers' => "100,101\n100"])->assertSessionHasNoErrors();
        $this->post("$url/assign", ['numbers' => '100'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('course_user', 2);

        CourseAttempt::create(['course_id' => $course->id, 'user_id' => $good->id, 'correct' => 5, 'total' => 5, 'is_passed' => true, 'expires_at' => now()->addDay()]);
        CourseAttempt::create(['course_id' => $course->id, 'user_id' => $bad->id, 'correct' => 2, 'total' => 5, 'is_passed' => false]);
        $this->get($url)->assertOk()->assertSee('Имя 100')->assertSee('Имя 101')->assertDontSee('Имя 102')->assertSee('2 из 5');
        $this->get("$url?show=passed")->assertSee('Имя 100')->assertDontSee('Имя 101');
        $this->get("$url?show=left")->assertDontSee('Имя 100')->assertSee('Имя 101');
        $this->travel(2)->days();
        $this->get("$url?show=left")->assertSee('Имя 100')->assertSee('Срок истёк');

        $this->post("$url/unassign/{$bad->id}");
        $this->get($url)->assertDontSee('Имя 101');
        $this->assertDatabaseCount('course_attempts', 2);
    }

    public function test_file_is_only_for_assigned_employees(): void
    {
        $path = UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')->store('courses', 'local');
        $course = $this->course(['for_all' => false, 'file_kz' => $path]);
        $course->users()->attach($me = $this->user('100'));
        $url = "/api/courses/{$course->id}/file";
        Sanctum::actingAs($me);
        $this->get("$url?lang=kz")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->getJson($url)->assertNotFound();
        $this->getJson('/api/courses')->assertJsonPath('data.0.file_kz', sha1($path));
        Sanctum::actingAs($this->user('101'));
        $this->getJson("$url?lang=kz")->assertNotFound();
    }

    public function test_other_roles_cannot_manage_courses(): void
    {
        $trainer = $this->trainer();
        $course = $this->course();
        $hr = $this->user('hr', 'hr');
        $this->actingAs($hr)->get('/admin/courses')->assertForbidden();
        $this->get("/admin/courses/{$course->id}")->assertForbidden();
        foreach (['', "/{$course->id}", "/{$course->id}/toggle", "/{$course->id}/questions", "/{$course->id}/questions/{$course->questions[0]->id}/delete", "/{$course->id}/assign", "/{$course->id}/unassign/1"] as $path) {
            $this->post("/admin/courses$path")->assertForbidden();
        }
        $item = new MenuItem(['route' => 'admin.courses', 'url' => '']);
        $this->assertSame([false, true], [$hr->can('browse', $item), $trainer->can('browse', $item)]);
    }
}
