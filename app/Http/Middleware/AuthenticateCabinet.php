<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Вход в кабинет сотрудника. Хранится в сессии отдельно от входа в админку:
 * SMS-код не должен открывать админку, а сотрудник виден только внутри этого запроса.
 */
class AuthenticateCabinet
{
    public const IDLE_MINUTES = 30;

    public function handle(Request $request, Closure $next)
    {
        $session = $request->session();
        $login = $session->get('cabinet');
        $isFresh = $login && $login['seen_at'] >= now()->subMinutes(self::IDLE_MINUTES)->timestamp;
        // Доступ могли закрыть после входа
        $user = $isFresh ? User::whereNull('access_blocked_at')->find($login['user_id']) : null;
        if (! $user) {
            $session->forget('cabinet');

            return redirect()->route('cabinet.login')->withErrors($login ? ['expired' => 'x'] : []);
        }
        $session->put('cabinet', ['user_id' => $user->id, 'seen_at' => now()->timestamp]);
        Auth::guard('web')->setUser($user);
        App::setLocale($session->get('cabinet_lang', 'ru'));

        $response = $next($request);
        // После выхода страницы не должны открываться кнопкой «Назад»
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'DENY');

        return $response;
    }
}
