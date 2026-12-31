<?php

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use App\Models\SupportThread;
use Illuminate\Http\Request;

/** Служба поддержки: чаты сотрудников. Чаты без сообщений не показываем. Сам чат открывает Voyager */
class SupportThreadAdminController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->hasPermission('browse_support_threads'), 403);
        $filters = $request->validate(['number' => 'nullable|string|max:50', 'show' => 'nullable|in:all']);

        $last = SupportMessage::selectRaw('thread_id, max(id) as last_id')->groupBy('thread_id');
        $all = fn () => SupportThread::joinSub($last, 'last', 'last.thread_id', '=', 'support_threads.id')
            ->when($filters['number'] ?? null, fn ($q, $number) => $q->whereHas('user', fn ($q) => $q->where('employee_number', $number)));
        // Последним написал сам сотрудник
        $waiting = fn () => $all()->join('support_messages as message', 'message.id', '=', 'last.last_id')
            ->whereColumn('message.user_id', 'support_threads.user_id');

        $show = $filters['show'] ?? null;
        // Первыми те, кто ждёт дольше. В общем списке первыми свежие
        $threads = ($show ? $all()->orderByDesc('last_id') : $waiting()->orderBy('last_id'))
            ->select('support_threads.*', 'last_id')->with('user.subdivision')->paginate(50)->withQueryString();

        return view('admin.support-threads', [
            'threads' => $threads,
            'messages' => SupportMessage::whereIn('id', $threads->pluck('last_id'))->get()->keyBy('id'),
            'number' => $filters['number'] ?? null,
            'show' => $show,
            'counts' => [null => $waiting()->count(), 'all' => $all()->count()],
        ]);
    }
}
