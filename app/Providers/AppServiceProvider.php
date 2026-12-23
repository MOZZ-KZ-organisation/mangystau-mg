<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $email = fn (Request $r) => mb_strtolower(trim((string) $r->input('email')));

        // Код из 4 цифр: ограничиваем и выдачу новых кодов, и попытки ввода
        RateLimiter::for('otp-send', fn (Request $r) => [
            Limit::perMinutes(10, 3)->by('send:' . $email($r)),
            Limit::perDay(10)->by('send-day:' . $email($r)),
            Limit::perMinute(10)->by('send-ip:' . $r->ip()),
        ]);
        RateLimiter::for('otp-verify', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('verify:' . $email($r)),
            Limit::perDay(20)->by('verify-day:' . $email($r)),
            Limit::perMinute(20)->by('verify-ip:' . $r->ip()),
        ]);
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('login:' . $email($r) . '|' . $r->ip()),
            Limit::perMinute(30)->by('login-ip:' . $r->ip()),
        ]);

        //
    }
}
