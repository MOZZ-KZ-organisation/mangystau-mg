<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends \TCG\Voyager\Models\User
{
    use HasFactory, HasApiTokens, Notifiable;
    protected $fillable = [
        'name',
        'employee_number',
        'email',
        'phone',
        'password',
        'role_id',
        'subdivision_id',
        'birth_date'
    ];

    protected $hidden = [
        'two_factor_secret',
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'email_verified_at' => 'datetime',
            'pass_blocked_at' => 'datetime',
            'access_blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value));
    }

    public function subdivision()
    {
        return $this->belongsTo(Subdivision::class, 'subdivision_id');
    }

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    /** Кто согласует заявки: личный руководитель или руководитель подразделения */
    public function approver(): ?User
    {
        $approver = $this->manager ?? $this->subdivision?->manager;

        // Уволенный руководитель заявку не увидит
        return $approver?->is($this) || $approver?->access_blocked_at ? null : $approver;
    }

    public function pendingContacts()
    {
        return $this->hasOne(ContactChange::class)->where('status', 'pending');
    }

    /** Увольнение: закрываем все способы входа и пропуск, история остаётся */
    public function blockAccess(): void
    {
        DB::transaction(function () {
            $user = self::lockForUpdate()->findOrFail($this->id);
            if (! $user->access_blocked_at) {
                $now = now();
                $user->forceFill([
                    'access_blocked_at' => $now,
                    'pass_blocked_at' => $user->pass_blocked_at ?? $now,
                    // Отключает «Запомнить меня» в админке
                    'remember_token' => Str::random(60),
                ])->save();
            }
            UserDevice::where('user_id', $user->id)->get()->each->revoke();
            $user->tokens()->delete();
            DB::table('push_tokens')->where('user_id', $user->id)->delete();
            SmsCode::where('user_id', $user->id)->delete();
            EmailVerificationCode::where('email', $user->email)->delete();
            $user->pendingContacts()->update(['status' => 'cancelled']);
        });
    }

    public function unblockAccess(): void
    {
        DB::transaction(function () {
            $user = self::lockForUpdate()->findOrFail($this->id);
            // Пропуск, заблокированный раньше по другой причине, остаётся заблокированным
            $isSameBlock = $user->access_blocked_at && $user->pass_blocked_at?->equalTo($user->access_blocked_at);
            $user->forceFill(['access_blocked_at' => null] + ($isSameBlock ? ['pass_blocked_at' => null] : []))->save();
        });
    }

    /** Те же правила, что в approver(), но для выборки */
    public function scopeManagedBy(Builder $query, User $manager): void
    {
        $query->whereKeyNot($manager->id)->where(fn (Builder $q) => $q
            ->where('manager_id', $manager->id)
            ->orWhere(fn (Builder $q) => $q->whereNull('manager_id')
                ->whereIn('subdivision_id', Subdivision::where('manager_id', $manager->id)->select('id'))));
    }
}
