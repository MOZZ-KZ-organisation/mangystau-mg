<?php

namespace App\Providers;

use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        $this->loadTranslationsFrom(resource_path('cabinet'), 'cabinet');

        // Токен мог появиться в тот же момент, когда сотруднику закрыли доступ
        Sanctum::authenticateAccessTokensUsing(fn ($token, bool $isValid) => $isValid && ! $token->tokenable?->access_blocked_at);

        // Журнал аудита: входы и изменения данных
        Event::listen(Login::class, fn (Login $e) => Audit::write('login', null, ['guard' => $e->guard], $e->user->getAuthIdentifier()));
        Event::listen(Logout::class, fn (Logout $e) => Audit::write('logout', null, [], $e->user?->getAuthIdentifier()));
        // Выход не очищает сессию целиком, а отметку второго фактора оставлять нельзя
        Event::listen(Logout::class, fn () => request()->hasSession()
            && request()->session()->forget(['second_factor', 'second_factor_new']));
        Event::listen(Failed::class, fn (Failed $e) => Audit::write('login_failed', null, ['email' => $e->credentials['email'] ?? null]));
        foreach (['created', 'updated', 'deleted'] as $action) {
            Event::listen("eloquent.$action: *", fn (string $event, array $data) => Audit::model($action, $data[0]));
        }

        // Дополнительные роли и права ролей меняются мимо событий моделей
        Event::listen(RequestHandled::class, function (RequestHandled $e) {
            $r = $e->request;
            if (! $r->isMethodSafe() && $r->is('admin/users*', 'admin/roles*') && $r->user()) {
                Audit::write('admin_access_change', $r->method() . ' ' . $r->path(), $r->only(
                    'role_id', 'user_belongstomany_role_relationship', 'permissions'
                ) + ['status' => $e->response->getStatusCode()]);
            }
        });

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
        $who = fn (Request $r) => trim((string) ($r->input('identifier') ?? $r->input('device_id')));
        RateLimiter::for('activation-start', fn (Request $r) => [
            Limit::perMinutes(10, 3)->by('act:' . $who($r)),
            Limit::perDay(10)->by('act-day:' . $who($r)),
            Limit::perMinute(10)->by('act-ip:' . $r->ip()),
        ]);
        RateLimiter::for('activation-check', fn (Request $r) => [
            Limit::perMinute(10)->by('check:' . $who($r)),
            Limit::perMinute(30)->by('check-ip:' . $r->ip()),
        ]);
        // В форме кода номера нет: он хранится в сессии
        RateLimiter::for('cabinet-code', fn (Request $r) => [
            Limit::perMinute(10)->by('check:' . $r->session()->get('cabinet_login', $r->ip())),
            Limit::perMinute(30)->by('check-ip:' . $r->ip()),
        ]);
        RateLimiter::for('terminal-activate', fn (Request $r) => Limit::perMinute(5)->by('terminal:' . $r->ip()));
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('login:' . $email($r) . '|' . $r->ip()),
            Limit::perMinute(30)->by('login-ip:' . $r->ip()),
        ]);

        //
    }
}
