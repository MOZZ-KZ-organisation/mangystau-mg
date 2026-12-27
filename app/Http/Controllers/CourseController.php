<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseAttempt;
use App\Models\CourseQuestion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CourseController extends Controller
{
    /**
     * Курсы сотрудника вместе с вопросами, но без правильных ответов.
     * Оба языка сразу, чтобы сохранённые курсы работали без связи после смены языка.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $courses = Course::visibleTo($user)->with('questions')->latest('id')->get();
        $attempts = CourseAttempt::where('user_id', $user->id)->orderBy('id')->get()->groupBy('course_id');

        return response()->json(['data' => $courses->map(function (Course $course) use ($attempts) {
            $mine = $attempts->get($course->id, collect());
            $passed = $mine->last(fn (CourseAttempt $a) => $a->is_passed);

            return [
                'id' => $course->id,
                'title_ru' => $course->title_ru,
                'title_kz' => $course->title_kz,
                'content_ru' => $course->content_ru,
                'content_kz' => $course->content_kz,
                // У нового файла новый путь, поэтому приложение поймёт, что файл заменили
                'file_ru' => $course->file_ru ? sha1($course->file_ru) : null,
                'file_kz' => $course->file_kz ? sha1($course->file_kz) : null,
                'pass_percent' => $course->pass_percent,
                'status' => Course::statusFor($passed),
                'can_take' => Course::canTake($passed),
                'passed_at' => $passed?->created_at->toIso8601String(),
                'expires_at' => $passed?->expires_at?->toIso8601String(),
                'attempts_left' => $this->attemptsLeft($mine->filter(fn (CourseAttempt $a) => $a->created_at->isToday())->count()),
                'questions' => $course->questions->map(fn (CourseQuestion $q) => [
                    'id' => $q->id,
                    'text_ru' => $q->text_ru,
                    'text_kz' => $q->text_kz,
                    'options' => $q->options,
                ]),
            ];
        })]);
    }

    public function file(Request $request, int $id)
    {
        $course = Course::visibleTo($request->user())->findOrFail($id);
        $path = $course->{$request->query('lang') === 'kz' ? 'file_kz' : 'file_ru'};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'course.pdf', ['Content-Type' => 'application/pdf']);
    }

    /** answers: номер вопроса => номер варианта с нуля. Какие ответы неверны, не сообщаем */
    public function attempt(Request $request, int $id)
    {
        $user = $request->user();
        $course = Course::visibleTo($user)->with('questions')->findOrFail($id);
        $answers = $request->validate(['answers' => 'required|array|max:200', 'answers.*' => 'required|integer|min:0|max:20'])['answers'];
        $questions = $course->questions;
        if ($questions->isEmpty() || $questions->pluck('id')->diff(array_keys($answers))->isNotEmpty() || count($answers) !== $questions->count()) {
            return $this->refuse('COURSE_CHANGED');
        }

        return DB::transaction(function () use ($user, $course, $questions, $answers) {
            // Одновременные запросы не должны обойти ограничение
            User::whereKey($user->id)->lockForUpdate()->first();
            $mine = CourseAttempt::where(['user_id' => $user->id, 'course_id' => $course->id]);
            if (! Course::canTake((clone $mine)->where('is_passed', true)->latest('id')->first())) {
                return $this->refuse('COURSE_PASSED');
            }
            $today = (clone $mine)->where('created_at', '>=', today())->count();
            if ($today >= Course::ATTEMPTS_PER_DAY) {
                return $this->refuse('ATTEMPTS_EXHAUSTED');
            }

            $correct = $questions->filter(fn (CourseQuestion $q) => (int) $answers[$q->id] === $q->correct)->count();
            $isPassed = $course->isPassed($correct, $questions->count());
            CourseAttempt::create([
                'user_id' => $user->id, 'course_id' => $course->id,
                'correct' => $correct, 'total' => $questions->count(), 'is_passed' => $isPassed,
                'expires_at' => $isPassed && $course->valid_days ? now()->addDays($course->valid_days) : null,
            ]);

            return response()->json(['data' => [
                'is_passed' => $isPassed,
                'correct' => $correct,
                'total' => $questions->count(),
                'attempts_left' => $this->attemptsLeft($today + 1),
            ]]);
        });
    }

    private function attemptsLeft(int $today): int
    {
        return max(0, Course::ATTEMPTS_PER_DAY - $today);
    }

    private function refuse(string $code)
    {
        return response()->json(['message' => $code], 409);
    }
}
