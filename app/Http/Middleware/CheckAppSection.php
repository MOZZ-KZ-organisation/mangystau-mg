<?php

namespace App\Http\Middleware;

use App\Support\AppSections;
use Closure;
use Illuminate\Http\Request;

/** Закрытый для роли раздел не отдаёт данные, даже если запрос отправили мимо приложения */
class CheckAppSection
{
    public function handle(Request $request, Closure $next, string $section)
    {
        // Часть старых адресов открыта без входа, но приложение присылает токен и туда
        $user = $request->user() ?? auth('sanctum')->user();
        if (! $user || ! in_array($section, AppSections::hiddenFor($user), true)) {
            return $next($request);
        }

        return $request->is('cabinet/*')
            ? redirect()->route('cabinet.home')->withErrors(['SECTION_CLOSED' => 'x'])
            : response()->json(['message' => 'SECTION_CLOSED'], 403);
    }
}
