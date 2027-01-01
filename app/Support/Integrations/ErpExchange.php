<?php

namespace App\Support\Integrations;

use App\Models\ContactChange;
use App\Models\EmployeeRequest;
use App\Models\ExchangeRecord;
use App\Models\ShiftCheckIn;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Передача данных из приложения в ERP (раздел 4 ТЗ). Записи ищем сами, раз в минуту:
 * сбой обмена не мешает сотруднику, а созданное во время сбоя не теряется.
 * Формат запроса наш, до описания интерфейса ERP. Под неё меняются только send() и payload().
 */
class ErpExchange
{
    public const SYSTEM = 'erp';

    /** Через сколько минут повторить после каждой неудачи. Дальше — только вручную */
    public const PAUSES = [1, 5, 15, 60, 180, 720, 1440];

    private const LIMIT = 200;
    private const SECONDS = 50;

    public static function configured(): bool
    {
        // Данные сотрудников передаём только по шифрованному каналу
        return str_starts_with((string) config('services.erp.url'), 'https://') && self::since();
    }

    /** Более ранние данные не передаём: их в ERP внесли без приложения */
    private static function since(): ?string
    {
        return config('services.erp.since') ?: null;
    }

    /** Возвращает число переданных записей */
    public function run(): int
    {
        if (! self::configured()) {
            return 0;
        }

        // Второй запуск не должен отправить то же самое
        return (int) Cache::lock('erp-exchange', 300)->get(function () {
            $this->collect();

            return $this->sendDue();
        });
    }

    private function collect(): void
    {
        foreach ($this->sources() as $kind => $query) {
            $table = $query->getModel()->getTable();
            $query->whereNotExists(fn ($q) => $q->from('exchange_records')->where('system', self::SYSTEM)
                ->where('kind', $kind)->whereColumn('subject_id', "$table.id"))
                ->select("$table.id")->orderBy("$table.id")->limit(5000)->toBase()->pluck('id')->chunk(500)
                ->each(fn ($ids) => ExchangeRecord::insertOrIgnore($ids->map(fn ($id) => [
                    'system' => self::SYSTEM, 'direction' => 'out', 'kind' => $kind, 'subject_id' => $id,
                    'status' => 'waiting', 'next_attempt_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ])->values()->all()));
        }
    }

    /** @return array<string, Builder> Заявка идёт раньше решения по ней */
    private function sources(): array
    {
        $since = self::since();

        return [
            'request' => EmployeeRequest::where('created_at', '>=', $since),
            'request_result' => EmployeeRequest::where('created_at', '>=', $since)->where('status', '!=', 'pending'),
            'check_in' => ShiftCheckIn::where('created_at', '>=', $since),
            'contacts' => ContactChange::where('decided_at', '>=', $since)->where('status', 'approved'),
        ];
    }

    private function sendDue(): int
    {
        $sent = 0;
        $started = now();
        $due = ExchangeRecord::where('system', self::SYSTEM)->where('status', 'waiting')
            ->where('next_attempt_at', '<=', now())->orderBy('id')->limit(self::LIMIT)->get();
        foreach ($due as $record) {
            if ($started->diffInSeconds(now()) >= self::SECONDS) {
                break;
            }
            if ($record->kind === 'request_result' && ! $this->requestSent($record)) {
                $record->update(['next_attempt_at' => now()->addMinutes(5), 'error' => 'Ждёт, пока уйдёт сама заявка']);
                continue;
            }
            [$error, $isDown] = $this->send($record);
            if ($error === null) {
                $record->update(['status' => 'sent', 'attempts' => $record->attempts + 1, 'sent_at' => now(), 'error' => null]);
                $sent++;
                continue;
            }
            $pause = self::PAUSES[$record->attempts] ?? null;
            $record->update([
                'status' => $pause ? 'waiting' : 'failed',
                'attempts' => $record->attempts + 1,
                'next_attempt_at' => $pause ? now()->addMinutes($pause) : null,
                'error' => $error,
            ]);
            // Система недоступна: остальные ждут и не тратят свои попытки
            if ($isDown) {
                break;
            }
        }

        return $sent;
    }

    private function requestSent(ExchangeRecord $record): bool
    {
        return ExchangeRecord::where('system', self::SYSTEM)->where('kind', 'request')
            ->where('subject_id', $record->subject_id)->where('status', 'sent')->exists();
    }

    /** @return array{0: ?string, 1: bool} текст ошибки и признак, что недоступна вся система */
    private function send(ExchangeRecord $record): array
    {
        $subject = $record->subject();
        if (! $subject?->user) {
            return ['Запись уже удалена из приложения', false];
        }
        if (! $subject->user->employee_number) {
            return ['У сотрудника нет табельного номера', false];
        }

        try {
            $response = Http::withToken((string) config('services.erp.token'))->timeout(10)->withoutRedirecting()->acceptJson()
                // По этому номеру ERP узнаёт повтор и не создаёт вторую запись
                ->withHeaders(['Idempotency-Key' => $record->kind . '-' . $record->subject_id])
                ->post(rtrim((string) config('services.erp.url'), '/') . '/' . $record->kind, $this->payload($record->kind, $subject));
        } catch (ConnectionException) {
            // Текст исключения не пишем: в нём адрес внутренней системы
            return ['Нет связи с системой', true];
        }
        if ($response->successful()) {
            return [null, false];
        }
        $message = $response->json('message');

        return [
            'Код ' . $response->status() . (is_string($message) && $message !== '' ? ': ' . Str::limit($message, 200) : ''),
            $response->serverError() || in_array($response->status(), [401, 403, 429], true),
        ];
    }

    private function payload(string $kind, Model $subject): array
    {
        $number = fn (?User $user) => $user?->employee_number;

        return ['id' => $subject->id, 'employee_number' => $number($subject->user)] + match ($kind) {
            'request' => [
                'type' => $subject->type,
                'certificate_type' => $subject->certificate_type,
                'start_date' => $subject->start_date?->toDateString(),
                'end_date' => $subject->end_date?->toDateString(),
                'comment' => $subject->comment,
                'created_at' => $subject->created_at->toIso8601String(),
            ],
            'request_result' => [
                'status' => $subject->status,
                'decided_by' => $number($subject->decider),
                'decided_at' => $subject->decided_at?->toIso8601String(),
                'comment' => $subject->decision_comment,
            ],
            'check_in' => [
                'date' => $subject->date,
                'checked_in_at' => $subject->checked_in_at->toIso8601String(),
                'shift_starts_at' => $subject->shift_starts_at?->toIso8601String(),
                'is_planned' => $subject->is_planned,
            ],
            // Действующие значения: поздний повтор не должен вернуть в ERP прежний номер
            'contacts' => array_filter([
                'phone' => $subject->phone !== null ? $subject->user->phone : null,
                'email' => $subject->email !== null ? $subject->user->email : null,
            ]),
        };
    }
}
