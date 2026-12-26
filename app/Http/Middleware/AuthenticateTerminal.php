<?php

namespace App\Http\Middleware;

use App\Models\Terminal;
use Closure;
use Illuminate\Http\Request;

class AuthenticateTerminal
{
    public function handle(Request $request, Closure $next)
    {
        $terminal = Terminal::findByToken($request->bearerToken());
        if (! $terminal) {
            return response()->json(['message' => 'TERMINAL_ACTIVATION_REQUIRED'], 401);
        }
        // Мимо событий модели, чтобы не засорять журнал аудита
        Terminal::whereKey($terminal->id)->toBase()->update(['last_seen_at' => now()]);
        $request->attributes->set('terminal', $terminal);

        return $next($request);
    }
}
