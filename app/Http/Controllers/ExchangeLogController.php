<?php

namespace App\Http\Controllers;

use App\Models\ExchangeRecord;
use App\Support\Audit;
use App\Support\Integrations\ErpExchange;
use Illuminate\Http\Request;

/** ИТ-служба: что передано в системы заказчика и что не дошло */
class ExchangeLogController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);
        $status = array_key_exists((string) $request->query('status'), ExchangeRecord::STATUSES) ? $request->query('status') : null;
        $kind = array_key_exists((string) $request->query('kind'), ExchangeRecord::KINDS) ? $request->query('kind') : null;

        return view('admin.exchange-log', [
            'connected' => ErpExchange::configured(),
            'records' => ExchangeRecord::when($status, fn ($q) => $q->where('status', $status))
                ->when($kind, fn ($q) => $q->where('kind', $kind))->latest('id')->paginate(50)->withQueryString(),
            'counts' => ExchangeRecord::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'status' => $status,
            'kind' => $kind,
        ]);
    }

    /** Вернуть в очередь одну запись или все с ошибкой */
    public function retry(Request $request)
    {
        $this->allow($request);
        $id = $request->validate(['id' => 'nullable|integer'])['id'] ?? null;
        $count = ExchangeRecord::when($id, fn ($q) => $q->whereKey($id)->where('status', '!=', 'sent'), fn ($q) => $q->where('status', 'failed'))
            ->update(['status' => 'waiting', 'attempts' => 0, 'next_attempt_at' => now()]);
        if (! $count) {
            return back()->withErrors('Отправлять нечего: записи уже переданы');
        }
        Audit::write('exchange_retry', $id ? "ExchangeRecord:$id" : null, ['count' => $count]);

        return back()->with(['message' => "Вернули в очередь: $count", 'alert-type' => 'success']);
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_exchange_log'), 403);
    }
}
