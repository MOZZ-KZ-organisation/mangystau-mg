<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Новый телефон или почта сотрудника. До решения кадров действуют прежние */
class ContactChange extends Model
{
    public const STATUSES = [
        'pending' => 'Ждёт решения', 'approved' => 'Подтверждено', 'rejected' => 'Отклонено', 'cancelled' => 'Отменено',
    ];

    protected $guarded = [];
    protected $casts = ['decided_at' => 'datetime'];

    /** У сотрудника одна открытая заявка: новые значения дополняют её, а возврат к прежним отменяет */
    public static function request(User $user, array $contacts): void
    {
        DB::transaction(function () use ($user, $contacts) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $change = $user->pendingContacts()->first() ?? new self(['user_id' => $user->id, 'status' => 'pending']);
            foreach ($contacts as $field => $value) {
                $change->$field = $value === ($field === 'phone' ? Phone::normalize($user->phone) : $user->$field) ? null : $value;
            }
            if ($change->phone === null && $change->email === null) {
                if ($change->exists) {
                    $change->update(['status' => 'cancelled']);
                }

                return;
            }
            $change->save();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
