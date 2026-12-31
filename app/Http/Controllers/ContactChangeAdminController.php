<?php

namespace App\Http\Controllers;

use App\Jobs\SendPush;
use App\Models\ContactChange;
use App\Models\SmsCode;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Кабинет кадров: подтверждение новых телефонов и почты */
class ContactChangeAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->allow($request);

        return view('admin.contact-changes', [
            'pending' => ContactChange::with('user.subdivision')->where('status', 'pending')->oldest('id')->paginate(50),
            'decided' => ContactChange::with('user', 'decider')->whereIn('status', ['approved', 'rejected'])
                ->latest('decided_at')->latest('id')->limit(50)->get(),
        ]);
    }

    public function decide(Request $request, ContactChange $change)
    {
        $this->allow($request);
        // Значения приходят со страницы: сотрудник мог изменить заявку, пока её читали
        $data = $request->validate([
            'status' => 'required|in:approved,rejected',
            'phone' => 'nullable|string',
            'email' => 'nullable|string',
        ]);

        $error = DB::transaction(function () use ($request, $change, $data) {
            $user = User::lockForUpdate()->findOrFail($change->user_id);
            $change = ContactChange::lockForUpdate()->findOrFail($change->id);
            if ($user->is($request->user())) {
                return 'Свои контакты должен подтвердить другой сотрудник';
            }
            if ($change->status !== 'pending' || $change->phone !== ($data['phone'] ?? null) || $change->email !== ($data['email'] ?? null)) {
                return 'Заявка уже изменилась. Проверьте список ещё раз';
            }
            if ($data['status'] === 'approved') {
                if ($taken = $this->taken($change, $user)) {
                    return $taken;
                }
                $user->update(array_filter($change->only('phone', 'email'), fn ($value) => $value !== null));
                // Код, отправленный на прежний номер, больше не действует
                SmsCode::where('user_id', $user->id)->delete();
            }
            $change->update(['status' => $data['status'], 'decided_by' => $request->user()->id, 'decided_at' => now()]);

            return null;
        });
        if ($error) {
            return back()->withErrors($error);
        }

        SendPush::toUsers([$change->user_id], ['ru' => 'Контакты', 'kz' => 'Байланыс деректері'], $data['status'] === 'approved'
            ? ['ru' => 'Кадры подтвердили изменение', 'kz' => 'Кадр қызметі өзгерісті растады']
            : ['ru' => 'Кадры отклонили изменение', 'kz' => 'Кадр қызметі өзгерісті қабылдамады'], 'editProfile');

        return back()->with(['message' => 'Сохранено', 'alert-type' => 'success']);
    }

    /** Пока заявка ждала, контакт мог занять другой сотрудник */
    private function taken(ContactChange $change, User $user): ?string
    {
        $others = User::whereKeyNot($user->id);
        if ($change->phone && (clone $others)->whereIn('phone', Phone::variants($change->phone))->exists()) {
            return 'Этот телефон уже записан у другого сотрудника';
        }

        return $change->email && $others->where('email', $change->email)->exists()
            ? 'Эта почта уже записана у другого сотрудника' : null;
    }

    private function allow(Request $request): void
    {
        abort_unless($request->user()->hasPermission('browse_contact_changes'), 403);
    }
}
