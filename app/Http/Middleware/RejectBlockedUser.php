<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Закрывает админку сотруднику без доступа, даже если вход уже выполнен */
class RejectBlockedUser
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->access_blocked_at) {
            return $next($request);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('voyager.login')->withErrors(['email' => 'Доступ закрыт. Обратитесь в отдел кадров']);
    }
}
