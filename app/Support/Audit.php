<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

class Audit
{
    private const SECRET = ['password', 'password_confirmation', 'remember_token', 'token', 'code', '_token', 'code_hash', 'token_hash', 'two_factor_secret'];

    // Служебные записи, которые не нужны в журнале
    private const SKIP = [AuditLog::class, 'PersonalAccessToken', 'OtpCode', 'EmailVerificationCode', 'NewsRead', 'SmsCode', 'UserDevice', 'RevokedQrKey', 'ExchangeRecord'];

    public static function write(string $action, ?string $subject = null, array $details = [], ?int $userId = null): void
    {
        try {
            foreach (self::SECRET as $key) {
                if (array_key_exists($key, $details)) {
                    $details[$key] = '***';
                }
            }
            AuditLog::create([
                'user_id' => $userId ?? auth()->id() ?? auth('sanctum')->id(),
                'action' => $action,
                'subject' => $subject,
                'details' => $details ?: null,
                'ip' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            ]);
        } catch (Throwable $e) {
            // Сбой журнала не должен ломать работу пользователя
            report($e);
        }
    }

    public static function model(string $action, Model $model): void
    {
        if (Str::contains($model::class, self::SKIP)) {
            return;
        }
        $data = $action === 'updated' ? $model->getChanges() : $model->getAttributes();
        // Тексты личной переписки и заявок в журнал не копируем
        unset($data['updated_at'], $data['created_at'], $data['remember_token'], $data['body'], $data['comment'], $data['decision_comment']);
        if ($action === 'updated' && ! $data) {
            return;
        }
        $data = array_map(fn ($v) => is_string($v) ? Str::limit($v, 200) : $v, $data);

        self::write($action, class_basename($model) . ':' . $model->getKey(), $data);
    }
}
