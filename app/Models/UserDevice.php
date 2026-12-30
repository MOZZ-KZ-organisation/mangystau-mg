<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class UserDevice extends Model
{
    private const TOKEN_PREFIX = 'device:';

    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';

    public static function ofToken(PersonalAccessToken $token): ?self
    {
        return str_starts_with($token->name, self::TOKEN_PREFIX)
            ? self::find(substr($token->name, strlen(self::TOKEN_PREFIX)))
            : null;
    }

    /** У устройства один действующий токен: новый заменяет прежний */
    public function issueToken(User $user): string
    {
        $this->tokens()->delete();

        return $user->createToken(
            self::TOKEN_PREFIX . $this->id,
            expiresAt: now()->addDays((int) config('sanctum.device_token_days')),
        )->plainTextToken;
    }

    /** После этого на устройстве нужна новая активация */
    public function revoke(): void
    {
        if ($this->qr_key) {
            RevokedQrKey::add($this->qr_key);
        }
        $this->tokens()->delete();
        // На утерянный телефон не должны приходить уведомления
        DB::table('push_tokens')->where('device_id', $this->id)->delete();
        $this->delete();
    }

    /** Запоминаем ключ пропуска, чтобы отключить его вместе с телефоном */
    public function useQrKey(string $key): void
    {
        // Телефон снова прошёл вход по SMS, поэтому его ключ опять действует
        RevokedQrKey::whereKey($key)->delete();
        if ($this->qr_key !== $key) {
            if ($this->qr_key) {
                RevokedQrKey::add($this->qr_key);
            }
            $this->update(['qr_key' => $key]);
        }
    }

    private function tokens()
    {
        return PersonalAccessToken::where('name', self::TOKEN_PREFIX . $this->id);
    }
}
