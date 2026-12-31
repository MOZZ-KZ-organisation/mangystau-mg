<?php

namespace App\Http\Controllers;

use App\Models\Briefing;
use App\Models\BriefingCompletion;
use App\Models\MedicalExam;
use App\Models\PpeIssue;
use App\Models\RevokedQrKey;
use App\Models\ScannerGrant;
use App\Models\Terminal;
use App\Models\TerminalEvent;
use App\Models\User;
use App\Models\WorkDay;
use App\Support\Audit;
use App\Support\Clearance;
use App\Support\Integrations\DemoErp;
use App\Support\QrCode;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** API планшетов на КПП, в столовой, медпункте и киоске. Сканер в приложении сотрудника работает через те же методы */
class TerminalController extends Controller
{
    /** Какой код принимает терминал */
    private const KINDS = ['gate' => QrCode::PASS, 'canteen' => QrCode::MEAL, 'medical' => QrCode::PASS, 'kiosk' => QrCode::PASS];

    /** На столько дней вперёд киоск показывает график */
    private const KIOSK_DAYS = 14;

    public function activate(Request $request)
    {
        $data = $request->validate(['code' => 'required|string|max:20']);
        $result = Terminal::activate($data['code']);
        if (! $result) {
            return response()->json(['message' => 'Неверный код или код истек.'], 400);
        }
        [$terminal, $token] = $result;
        Audit::write('terminal_activated', 'Terminal:' . $terminal->id);

        return response()->json(['token' => $token, 'terminal' => $this->describe($terminal)]);
    }

    /**
     * Всё, что нужно планшету для работы без связи.
     * Если ничего не изменилось, ответ пустой с кодом 304 (заголовок If-None-Match).
     */
    public function sync(Request $request)
    {
        $terminal = $this->terminal($request);
        $grant = $request->attributes->get('scanner_grant');

        return response()->json(['data' => [
            // Есть только у телефона сотрудника. Время ответа сюда не добавлять: пропадёт ответ 304
            ...($grant ? ['scanner' => [
                'user_id' => $grant->user_id,
                'expires_at' => $grant->ends_at?->getTimestamp(),
                'offline_hours' => ScannerGrant::OFFLINE_HOURS,
            ]] : []),
            'terminal' => $this->describe($terminal),
            'public_key' => QrCode::publicKey(),
            'max_age' => QrCode::MAX_AGE,
            // Кого нет в списке, того планшет не пропускает
            // Киоск без связи не работает: список сотрудников ему не нужен
            'employees' => $terminal->type === 'kiosk' ? [] : User::whereNotNull('employee_number')->whereNull('pass_blocked_at')->orderBy('id')
                ->toBase()->get(['id', 'name', 'employee_number']),
            'revoked_keys' => RevokedQrKey::where('expires_at', '>', now())->orderBy('qr_key')->pluck('qr_key'),
            // Обеды, выданные другими планшетами. Смена не длиннее суток
            'used_meals' => $terminal->type === 'canteen'
                ? TerminalEvent::whereNotNull('meal_key')->where('scanned_at', '>', now()->subDays(2))->orderBy('id')->pluck('meal_key')
                : [],
            // Допуск к смене нужен только КПП, который его проверяет
            'clearance_rule' => $this->clearanceRule($terminal),
            'clearances' => $this->clearanceRule($terminal) === 'off' ? [] : Clearance::all(),
        ]]);
    }

    /** Событие со связью и очередь, накопленная без связи. Повтор безопасен */
    public function events(Request $request)
    {
        $terminal = $this->terminal($request);
        abort_if($terminal->type === 'kiosk', 404);
        $data = $request->validate([
            'events' => 'required|array|min:1|max:100',
            'events.*.id' => 'required|uuid',
            'events.*.code' => 'required|string|max:400',
            'events.*.scanned_at' => 'required|integer|min:1|max:4000000000',
            'events.*.is_offline' => 'required|boolean',
            'events.*.direction' => 'nullable|in:in,out',
            // Время сканирования — когда показали код, решение врач может нажать и позже
            'events.*.decision' => [Rule::requiredIf($terminal->type === 'medical'), 'nullable', Rule::in(array_keys(Clearance::DECISIONS))],
        ]);
        $scanner = $request->attributes->get('scanner');

        return response()->json(['data' => array_map(function (array $event) use ($terminal, $scanner) {
            $saved = $this->save($terminal, $event, $scanner);

            return ['id' => $event['id'], 'result' => $saved->result, 'user_id' => $saved->user_id]
                + $this->clearanceOf($terminal, $saved);
        }, array_values($data['events']))]);
    }

    /** Киоск: сотрудник показал свой пропуск и видит свои данные. Только со связью: на планшете они не хранятся */
    public function kiosk(Request $request, DemoErp $erp)
    {
        $terminal = $this->terminal($request);
        abort_unless($terminal->type === 'kiosk', 404);
        $data = $request->validate(['code' => 'required|string|max:400']);
        $now = CarbonImmutable::now()->startOfSecond();
        $code = QrCode::verify($data['code'], QrCode::publicKey(), $now->getTimestamp());
        $result = $this->check($terminal, $code, $now);
        // В журнале видно, кто и на каком планшете открывал личные данные
        TerminalEvent::create([
            'terminal_id' => $terminal->id,
            'event_id' => (string) Str::uuid(),
            'user_id' => $code['user_id'] ?? null,
            'result' => $result,
            'is_offline' => false,
            'scanned_at' => $now,
        ]);

        return response()->json(['data' => [
            'result' => $result,
            'summary' => $result === TerminalEvent::ACCEPTED ? $this->summary(User::find($code['user_id']), $now, $erp) : null,
        ]])->header('Cache-Control', 'no-store');
    }

    /** Зарплаты здесь нет: экран киоска видят и другие люди */
    private function summary(User $user, CarbonImmutable $now, DemoErp $erp): array
    {
        $days = WorkDay::where('user_id', $user->id)->where('date', '>=', $now->toDateString())
            ->where('date', '<', $now->addDays(self::KIOSK_DAYS)->toDateString())->orderBy('date')->get();
        $done = BriefingCompletion::where('user_id', $user->id)->orderBy('completed_at')->get()->keyBy('briefing_id');

        return [
            'employee' => ['name' => $user->name, 'employee_number' => $user->employee_number],
            'schedule' => ['is_demo' => $days->contains('is_demo', true), 'days' => $days->map(fn (WorkDay $day) => $day->describe())],
            'clearance' => Clearance::of($user->id, $now),
            'medical_exam' => MedicalExam::where('user_id', $user->id)->first()?->describe(),
            // Оба языка сразу: язык на киоске меняют, когда код уже устарел
            'briefings' => Briefing::where('is_active', true)->latest('id')->get()->map(fn (Briefing $b) => [
                'id' => $b->id,
                'title_ru' => $b->title_ru,
                'title_kz' => $b->title_kz,
                'status' => $b->statusFor($done->get($b->id)),
                'expires_at' => $b->expiresAt($done->get($b->id))?->toIso8601String(),
            ]),
            'ppe' => PpeIssue::listFor($user->id),
            // Пока ERP не подключена, остаток отпуска есть только на тестовых данных
            'leave' => config('services.demo_data') ? $erp->leaveBalance($user) + ['is_demo' => true] : null,
        ];
    }

    private function save(Terminal $terminal, array $event, ?User $scanner): TerminalEvent
    {
        $find = fn () => TerminalEvent::where('terminal_id', $terminal->id)->where('event_id', $event['id'])->first();
        if ($saved = $find()) {
            return $saved;
        }

        $scannedAt = CarbonImmutable::createFromTimestamp($event['scanned_at'], config('app.timezone'));
        $code = QrCode::verify($event['code'], QrCode::publicKey(), $event['scanned_at']);
        $result = $scanner ? $this->checkScanner($terminal, $scanner, $event, $code, $scannedAt) : null;
        $result ??= $this->check($terminal, $code, $scannedAt);
        if ($result === TerminalEvent::ACCEPTED && $this->clearanceRule($terminal) === 'require' && ($event['direction'] ?? null) !== 'out'
            && Clearance::statusOf($code['user_id'], $scannedAt) !== Clearance::ALLOWED) {
            $result = TerminalEvent::NO_CLEARANCE;
        }
        $isMeal = $result === TerminalEvent::ACCEPTED && $terminal->type === 'canteen';
        $row = [
            'terminal_id' => $terminal->id,
            'event_id' => $event['id'],
            'user_id' => $code['user_id'] ?? null,
            'scanned_by' => $scanner?->id,
            'direction' => $event['direction'] ?? null,
            'result' => $result,
            'decision' => $terminal->type === 'medical' ? $event['decision'] : null,
            'is_offline' => $event['is_offline'],
            'meal_key' => $isMeal ? TerminalEvent::mealKey($code['user_id'], QrCode::shiftDate($code['from'])) : null,
            'scanned_at' => $scannedAt,
            'created_at' => now(),
        ];

        // Ничего не добавлено: либо это повтор события, либо обед за эту смену уже выдан
        if (TerminalEvent::insertOrIgnore($row) === 0 && ! $find()) {
            TerminalEvent::insertOrIgnore(['result' => TerminalEvent::MEAL_USED, 'meal_key' => null] + $row);
        }

        return $find();
    }

    /** Мог ли сотрудник сканировать этот код; null — мог */
    private function checkScanner(Terminal $terminal, User $scanner, array $event, ?array $code, CarbonImmutable $scannedAt): ?string
    {
        // Очередь без связи проверяем по времени сканирования: доступ могли снять уже после него
        $isAllowed = ScannerGrant::covering($terminal, $scanner, $scannedAt)
            && ($event['is_offline'] || ScannerGrant::covering($terminal, $scanner, now()));
        if (! $isAllowed) {
            return 'no_access';
        }

        return $code && $code['user_id'] === $scanner->id ? 'own_code' : null;
    }

    private function check(Terminal $terminal, ?array $code, CarbonImmutable $scannedAt): string
    {
        // Часы планшета не могут спешить: иначе он принимал бы ещё не начавшиеся талоны
        if (! $code || $scannedAt->gt(now()->addSeconds(QrCode::MAX_AGE))) {
            return 'invalid';
        }
        if ($code['kind'] !== self::KINDS[$terminal->type]) {
            return $code['kind'] === QrCode::DEMO_MEAL && $terminal->type === 'canteen' ? 'demo' : 'wrong_kind';
        }
        $user = User::whereNotNull('employee_number')->find($code['user_id']);
        if (! $user) {
            return 'unknown_employee';
        }
        // Проход до блокировки остаётся законным, даже если событие пришло позже
        if ($user->pass_blocked_at && $scannedAt->gte($user->pass_blocked_at)) {
            return 'blocked';
        }

        return RevokedQrKey::where('qr_key', $code['device_key'])->where('revoked_at', '<=', $scannedAt)->exists()
            ? 'revoked'
            : TerminalEvent::ACCEPTED;
    }

    /** Охраннику: допущен ли сотрудник к смене. На выходе допуск не нужен */
    private function clearanceOf(Terminal $terminal, TerminalEvent $event): array
    {
        $isChecked = $this->clearanceRule($terminal) !== 'off' && $event->direction !== 'out'
            && in_array($event->result, [TerminalEvent::ACCEPTED, TerminalEvent::NO_CLEARANCE], true);

        return $isChecked ? ['clearance' => Clearance::statusOf($event->user_id, $event->scanned_at)] : [];
    }

    private function clearanceRule(Terminal $terminal): string
    {
        return $terminal->type === 'gate' ? $terminal->clearance_rule : 'off';
    }

    private function terminal(Request $request): Terminal
    {
        return $request->attributes->get('terminal');
    }

    private function describe(Terminal $terminal): array
    {
        return ['id' => $terminal->id, 'name' => $terminal->name, 'type' => $terminal->type];
    }
}
