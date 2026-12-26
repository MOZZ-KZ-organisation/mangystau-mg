<?php

namespace App\Models;

use App\Support\QrCode;
use Illuminate\Database\Eloquent\Model;

/** Ключи отвязанных телефонов: терминал не принимает их коды до конца срока пропуска */
class RevokedQrKey extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'qr_key';
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['revoked_at' => 'datetime', 'expires_at' => 'datetime'];

    public static function add(string $key): void
    {
        self::where('expires_at', '<', now())->delete();
        // Талон на ночную смену последнего дня действует ещё сутки
        self::updateOrCreate(['qr_key' => $key], [
            'revoked_at' => now(), 'expires_at' => now()->addDays(QrCode::DAYS + 1),
        ]);
    }
}
