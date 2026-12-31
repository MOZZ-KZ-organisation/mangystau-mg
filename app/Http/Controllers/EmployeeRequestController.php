<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Resources\EmployeeRequestResource;
use App\Jobs\SendPush;
use App\Models\EmployeeRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeRequestController extends Controller
{
    /** Свои заявки и заявки подчинённых, если сотрудник руководитель */
    public function index(Request $request)
    {
        $user = $request->user();
        $pending = EmployeeRequest::managedBy($user)->where('status', 'pending')->oldest('id')->get();
        $decided = EmployeeRequest::where('decided_by', $user->id)->latest('decided_at')->limit(50)->get();

        return response()->json(['data' => [
            'approver_name' => $user->approver()?->name,
            'is_approver' => $decided->isNotEmpty() || User::managedBy($user)->exists(),
            'mine' => EmployeeRequestResource::collection(
                EmployeeRequest::with('user.subdivision', 'decider')->where('user_id', $user->id)->latest('id')->limit(200)->get()
            ),
            'incoming' => EmployeeRequestResource::collection(
                $pending->concat($decided)->load('user.subdivision', 'decider')
            ),
        ]]);
    }

    public function store(StoreEmployeeRequest $request)
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {
            // Одновременные заявки одного сотрудника проверяются по очереди
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $mine = EmployeeRequest::where('user_id', $user->id);

            if ($sent = (clone $mine)->where('client_key', $data['client_key'])->first()) {
                return new EmployeeRequestResource($sent);
            }
            if (! $approver = $user->approver()) {
                return response()->json(['message' => 'NO_APPROVER'], 409);
            }
            if (isset($data['start_date']) && (clone $mine)->whereIn('status', ['pending', 'approved'])
                ->whereDate('start_date', '<=', $data['end_date'])
                ->whereDate('end_date', '>=', $data['start_date'])->exists()) {
                return response()->json(['message' => 'REQUEST_OVERLAP'], 409);
            }
            $created = EmployeeRequest::create($data + ['user_id' => $user->id, 'status' => 'pending']);
            SendPush::toUsers([$approver->id], ['ru' => 'Новая заявка', 'kz' => 'Жаңа өтінім'],
                ['ru' => 'Нужно ваше решение', 'kz' => 'Сіздің шешіміңіз қажет'], 'requests');

            return (new EmployeeRequestResource($created))->response()->setStatusCode(201);
        });
    }

    public function cancel(Request $request, int $id)
    {
        return $this->close($id, EmployeeRequest::where('user_id', $request->user()->id), ['status' => 'cancelled']);
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => 'nullable|required_if:status,rejected|string|max:1000',
        ]);

        return $this->close($id, EmployeeRequest::managedBy($request->user()), [
            'status' => $data['status'],
            'decision_comment' => $data['comment'] ?? null,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);
    }

    /** Решение принимается один раз, в том числе при одновременных запросах */
    private function close(int $id, $allowed, array $changes)
    {
        return DB::transaction(function () use ($id, $allowed, $changes) {
            $item = $allowed->lockForUpdate()->findOrFail($id);
            if ($item->status !== 'pending') {
                return response()->json(['message' => 'REQUEST_CLOSED'], 409);
            }
            $item->update($changes);
            if (isset($changes['decided_by'])) {
                SendPush::toUsers([$item->user_id], ['ru' => 'Есть решение по заявке', 'kz' => 'Өтінім бойынша шешім бар'],
                    ['ru' => 'Откройте раздел «Заявки»', 'kz' => '«Өтінімдер» бөлімін ашыңыз'], 'requests');
            }

            return new EmployeeRequestResource($item);
        });
    }
}
