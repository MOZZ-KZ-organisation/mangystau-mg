<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Место: КПП, столовая, медпункт или киоск, и планшет на нём. Это не пользователь: к данным сотрудников через API доступа у него нет */
class Terminal extends Model
{
    public const TYPES = ['gate' => 'КПП', 'canteen' => 'Столовая', 'medical' => 'Медпункт', 'kiosk' => 'Киоск самообслуживания'];

    /** Что делает КПП, если у сотрудника нет допуска к смене */
    public const CLEARANCE_RULES = ['off' => 'Не проверять', 'warn' => 'Предупреждать', 'require' => 'Не пропускать'];
    public const CODE_MINUTES = 15;

    // Без похожих знаков: 0 и O, 1 и I
    private const CODE_ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    protected $guarded = [];
    protected $hidden = ['code_hash', 'token_hash'];
    protected $casts = [
        'code_expires_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'blocked_at' => 'datetime',
    ];

    /** Код показываем один раз. Прежний планшет работает, пока код не введут на новом */
    public function newCode(): string
    {
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }
        $this->update(['code_hash' => self::hash($code), 'code_expires_at' => now()->addMinutes(self::CODE_MINUTES)]);

        return $code;
    }

    /** Меняет код на токен; null — код неверный, просрочен или уже использован */
    public static function activate(string $code): ?array
    {
        $hash = self::hash(mb_strtoupper(trim($code)));
        $terminal = self::where('code_hash', $hash)->where('code_expires_at', '>', now())->whereNull('blocked_at')->first();
        $token = Str::random(64);
        // Условие в запросе: из двух одновременных попыток пройдёт одна
        $isActivated = $terminal && self::whereKey($terminal->id)->where('code_hash', $hash)->update([
            'code_hash' => null, 'code_expires_at' => null, 'token_hash' => self::hash($token),
        ]);

        return $isActivated ? [$terminal, $token] : null;
    }

    public static function findByToken(?string $token): ?self
    {
        return $token ? self::where('token_hash', self::hash($token))->whereNull('blocked_at')->first() : null;
    }

    private static function hash(string $value): string
    {
        return hash_hmac('sha256', $value, app('encrypter')->getKey());
    }
}
