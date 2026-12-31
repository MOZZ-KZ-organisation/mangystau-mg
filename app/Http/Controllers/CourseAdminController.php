<?php

namespace App\Http\Controllers;

use App\Jobs\SendPush;
use App\Models\Course;
use App\Models\CourseAttempt;
use App\Models\CourseQuestion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Учебный центр: курсы, вопросы, назначение и результаты */
class CourseAdminController extends Controller
{
    public const OPTIONS = 5;

    public function index(Request $request)
    {
        $this->allow($request);

        return view('admin.courses', ['courses' => Course::withCount('questions', 'users')->latest('id')->paginate(20)]);
    }

    public function store(Request $request)
    {
        $this->allow($request);
        $course = Course::create($this->validated($request, new Course()));

        return redirect()->route('admin.courses.show', $course)->with($this->message('Курс создан. Добавьте вопросы и покажите его сотрудникам'));
    }

    public function show(Request $request, Course $course)
    {
        $this->allow($request);
        $filters = $request->validate(['show' => 'nullable|in:passed,left', 'number' => 'nullable|string|max:50']);
        $show = $filters['show'] ?? null;
        $valid = CourseAttempt::where('course_id', $course->id)->where('is_passed', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->select('user_id');
        $users = User::query()
            ->when(! $course->for_all, fn ($q) => $q->whereIn('id', $course->users()->select('users.id')))
            ->when($filters['number'] ?? null, fn ($q, $number) => $q->where('employee_number', $number))
            ->when($show === 'passed', fn ($q) => $q->whereIn('id', $valid))
            ->when($show === 'left', fn ($q) => $q->whereNotIn('id', $valid))
            ->orderBy('name')->orderBy('id')->paginate(50)->withQueryString();

        return view('admin.course', [
            'course' => $course->load('questions'),
            'users' => $users,
            'attempts' => $course->attempts()->whereIn('user_id', $users->pluck('id'))->orderBy('id')->get()->groupBy('user_id'),
            'show' => $show,
            'number' => $filters['number'] ?? null,
        ]);
    }

    public function update(Request $request, Course $course)
    {
        $this->allow($request);
        $course->update($this->validated($request, $course));

        return $this->saved('Курс сохранён');
    }

    public function toggle(Request $request, Course $course)
    {
        $this->allow($request);
        if (! $course->is_active && ! $course->questions()->exists()) {
            return back()->withErrors('Сначала добавьте хотя бы один вопрос');
        }
        $course->update(['is_active' => ! $course->is_active]);
        $this->notify($course);

        return $this->saved($course->is_active ? 'Сотрудники видят курс' : 'Курс скрыт. Результаты сохранились');
    }

    public function storeQuestion(Request $request, Course $course)
    {
        $this->allow($request);
        if ($course->is_active) {
            return $this->hideFirst();
        }
        $data = $request->validate([
            'text_ru' => 'required|string|max:1000',
            'text_kz' => 'required|string|max:1000',
            'options' => 'required|array|max:' . self::OPTIONS,
            'options.*.ru' => 'nullable|string|max:500',
            'options.*.kz' => 'nullable|string|max:500',
            'correct' => 'required|integer|min:0|max:' . (self::OPTIONS - 1),
        ], ['correct.*' => 'Отметьте правильный ответ']);

        $options = [];
        $correct = null;
        foreach ($data['options'] as $i => $option) {
            [$ru, $kz] = [trim($option['ru'] ?? ''), trim($option['kz'] ?? '')];
            if ($ru === '' && $kz === '') {
                continue;
            }
            if ($ru === '' || $kz === '') {
                return back()->withInput()->withErrors('Каждый вариант ответа нужен на двух языках');
            }
            if ((int) $i === (int) $data['correct']) {
                $correct = count($options);
            }
            $options[] = compact('ru', 'kz');
        }
        if (count($options) < 2) {
            return back()->withInput()->withErrors('Нужно хотя бы два варианта ответа');
        }
        if ($correct === null) {
            return back()->withInput()->withErrors('Правильным отмечен пустой вариант');
        }
        $course->questions()->create(['text_ru' => $data['text_ru'], 'text_kz' => $data['text_kz'], 'options' => $options, 'correct' => $correct]);

        return $this->saved('Вопрос добавлен');
    }

    public function destroyQuestion(Request $request, Course $course, CourseQuestion $question)
    {
        $this->allow($request);
        abort_unless($question->course_id === $course->id, 404);
        if ($course->is_active) {
            return $this->hideFirst();
        }
        $question->delete();

        return $this->saved('Вопрос удалён');
    }

    public function assign(Request $request, Course $course)
    {
        $this->allow($request);
        $numbers = collect(preg_split('/[\s,;]+/u', $request->validate(['numbers' => 'required|string|max:60000'])['numbers'], -1, PREG_SPLIT_NO_EMPTY))->unique();
        $users = User::whereIn('employee_number', $numbers)->pluck('employee_number', 'id');
        if ($missing = $numbers->diff($users->values())->take(20)->implode(', ')) {
            return back()->withInput()->withErrors("Никому не назначено. Не найдены табельные номера: $missing");
        }
        if ($double = $users->duplicates()->unique()->take(20)->implode(', ')) {
            return back()->withInput()->withErrors("Никому не назначено. Номер есть у нескольких сотрудников: $double");
        }
        $course->users()->syncWithoutDetaching($users->keys());
        $this->notify($course);

        return $this->saved('Курс назначен: ' . $users->count());
    }

    public function unassign(Request $request, Course $course, int $user)
    {
        $this->allow($request);
        $course->users()->detach($user);

        return $this->saved('Назначение снято. Результаты сохранились');
    }

    private function validated(Request $request, Course $course): array
    {
        $data = $request->validate([
            'title_ru' => 'required|string|max:255',
            'title_kz' => 'required|string|max:255',
            'content_ru' => 'required|string|max:20000',
            'content_kz' => 'required|string|max:20000',
            'pass_percent' => 'required|integer|min:1|max:100',
            'valid_days' => 'nullable|integer|min:1|max:3650',
            'for_all' => 'nullable|boolean',
            'file_ru' => 'nullable|file|mimes:pdf|max:20480',
            'file_kz' => 'nullable|file|mimes:pdf|max:20480',
        ], ['file_ru.*' => 'Файл — только PDF до 20 МБ', 'file_kz.*' => 'Файл — только PDF до 20 МБ']);
        $data['for_all'] = $request->boolean('for_all');
        foreach (['file_ru', 'file_kz'] as $field) {
            unset($data[$field]);
            if ($file = $request->file($field)) {
                $data[$field] = $file->store('courses', 'local');
                abort_unless($data[$field], 500);
                if ($course->$field) {
                    Storage::disk('local')->delete($course->$field);
                }
            }
        }

        return $data;
    }

    /** Чтобы изменить вопрос, курс скрывают и показывают снова: второй раз тех же сотрудников не беспокоим */
    private function notify(Course $course): void
    {
        if (! $course->is_active) {
            return;
        }
        $key = "course-push:$course->id";
        $notified = Cache::get($key, []);
        $users = ($course->for_all ? DB::table('push_tokens')->distinct() : $course->users()->select('users.id as user_id'))->pluck('user_id');
        $new = $users->diff($notified);
        SendPush::toUsers($new, ['ru' => 'Новый курс', 'kz' => 'Жаңа курс'], ['ru' => $course->title_ru, 'kz' => $course->title_kz], 'courses');
        Cache::put($key, $new->merge($notified)->values()->all(), now()->addDays(30));
    }

    private function hideFirst()
    {
        return back()->withInput()->withErrors('Сначала скройте курс: его могут проходить прямо сейчас');
    }

    private function saved(string $message)
    {
        return back()->with($this->message($message));
    }

    private function message(string $message): array
    {
        return ['message' => $message, 'alert-type' => 'success'];
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_courses'), 403);
    }
}
