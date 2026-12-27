<?php

namespace App\Http\Middleware;

use App\Models\ScannerGrant;
use App\Models\Terminal;
use App\Models\UserDevice;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/** Сотрудник с доступом к сканеру вместо планшета. Ставится после auth:sanctum */
class AuthenticateScanner
{
    /** @param string|null $mode queue — пускаем и после снятия доступа, чтобы принять накопленную очередь */
    public function handle(Request $request, Closure $next, ?string $mode = null)
    {
        $user = $request->user();
        $token = $user->currentAccessToken();
        if (! $token instanceof PersonalAccessToken || ! UserDevice::ofToken($token)) {
            return response()->json(['message' => 'EMPLOYEE_LOGIN_REQUIRED'], 403);
        }

        $terminal = Terminal::find($request->route('terminal'));
        $grant = $terminal ? ScannerGrant::covering($terminal, $user, now()) : null;
        $isAllowed = $grant || ($terminal && $mode === 'queue' && ScannerGrant::where('terminal_id', $terminal->id)
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()->subDays(ScannerGrant::QUEUE_DAYS)))
            ->exists());
        if (! $isAllowed) {
            return response()->json(['message' => 'SCANNER_ACCESS_REQUIRED'], 403);
        }
        $request->attributes->add(['terminal' => $terminal, 'scanner' => $user, 'scanner_grant' => $grant]);

        return $next($request);
    }
}
