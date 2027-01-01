<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Models\Announcement;
use App\Models\Briefing;
use App\Models\EmployeeRequest;
use App\Models\MedicalExam;
use App\Models\PpeIssue;
use App\Models\WorkDay;
use App\Support\AppSections;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Кабинет сотрудника в браузере. Правила и данные те же, что у приложения: страницы вызывают его контроллеры */
class CabinetController extends Controller
{
    public function home(Request $request)
    {
        $user = $request->user();
        $hidden = AppSections::hiddenFor($user);
        $hasSchedule = ! in_array('work_schedule', $hidden, true);

        return view('cabinet.home', [
            'user' => $user,
            'hasSchedule' => $hasSchedule,
            'shift' => ! $hasSchedule ? null : WorkDay::where('user_id', $user->id)->whereIn('type', WorkDay::SHIFTS)
                ->where('date', '>=', today()->toDateString())->orderBy('date')->first(),
            'exam' => MedicalExam::where('user_id', $user->id)->first(),
            'ppe' => PpeIssue::with('type')->open()->where('user_id', $user->id)
                ->orderByRaw('replace_at is null')->orderBy('replace_at')->orderBy('id')->get(),
            'incoming' => in_array('requests', $hidden, true) ? 0 : EmployeeRequest::managedBy($user)->where('status', 'pending')->count(),
            'briefings' => collect($this->briefingList($request))->where('status', '!=', 'done')->count(),
        ]);
    }

    public function schedule(Request $request, WorkScheduleController $api)
    {
        $value = (string) $request->query('month');
        $month = preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $value)
            ? CarbonImmutable::createFromFormat('!Y-m', $value) : CarbonImmutable::today()->startOfMonth();
        $request->query->set('month', $month->format('Y-m'));

        return view('cabinet.schedule', ['month' => $month] + $api->show($request)->getData(true)['data']);
    }

    public function requests(Request $request, EmployeeRequestController $api)
    {
        return view('cabinet.requests', $api->index($request)->getData(true)['data']);
    }

    public function storeRequest(StoreEmployeeRequest $request, EmployeeRequestController $api)
    {
        return $this->answer($request, $api->store($request), 'request_sent');
    }

    public function cancelRequest(Request $request, int $id, EmployeeRequestController $api)
    {
        return $this->answer($request, $api->cancel($request, $id), 'request_cancelled_ok');
    }

    public function decideRequest(Request $request, int $id, EmployeeRequestController $api)
    {
        return $this->answer($request, $api->decide($request, $id), 'decision_saved');
    }

    public function briefings(Request $request)
    {
        return view('cabinet.briefings', ['briefings' => $this->briefingList($request)]);
    }

    public function completeBriefing(Request $request, Briefing $briefing, BriefingController $api)
    {
        $api->complete($request, $briefing);

        return redirect()->route('cabinet.briefings')->with('done', 'briefing_saved');
    }

    public function announcements()
    {
        return view('cabinet.announcements', ['announcements' => Announcement::latest('id')->paginate(20)]);
    }

    private function briefingList(Request $request): array
    {
        $request->query->set('lang', app()->getLocale() === 'kk' ? 'kz' : 'ru');

        return app(BriefingController::class)->index($request)->getData(true)['data'];
    }

    /** Отказ приложению приходит кодом вроде REQUEST_OVERLAP, здесь он становится текстом */
    private function answer(Request $request, mixed $result, string $done)
    {
        $response = $result instanceof Response ? $result : $result->toResponse($request);
        $redirect = redirect()->route('cabinet.requests');

        return $response->isSuccessful()
            ? $redirect->with('done', $done)
            : $redirect->withInput()->withErrors([$response->getData(true)['message'] ?? 'other' => 'x']);
    }
}
