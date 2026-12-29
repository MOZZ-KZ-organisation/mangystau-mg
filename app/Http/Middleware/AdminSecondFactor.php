<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminSecondFactor
{
    public const ROLES = ['admin', 'it', 'hr'];

    public function handle(Request $request, Closure $next)
    {
        if (! config('auth.admin_2fa') || ! $request->is('admin', 'admin/*')
            || $request->is('admin/login', 'admin/logout', 'admin/second-factor', 'admin/voyager-assets*')) {
            return $next($request);
        }

        $user = $request->user();
        // Роль может быть и дополнительной
        if ($user && ($user->role && in_array($user->role->name, self::ROLES, true)
                || $user->roles()->whereIn('name', self::ROLES)->exists())
            && $request->session()->get('second_factor') !== $user->id) {
            return redirect()->route('admin.second-factor');
        }

        return $next($request);
    }
}
