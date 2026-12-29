<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SecondFactorController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $newSecret = null;
        if (! $user->two_factor_secret) {
            // Секрет сохраняется в аккаунт только после правильного кода
            $newSecret = $request->session()->get('second_factor_new') ?? Totp::secret();
            $request->session()->put('second_factor_new', $newSecret);
        }

        return view('admin.second-factor', ['newSecret' => $newSecret, 'email' => $user->email]);
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        abort_unless($user, 403);
        $request->validate(['code' => 'required|digits:6']);

        $secret = $user->two_factor_secret
            ? Crypt::decryptString($user->two_factor_secret)
            : $request->session()->get('second_factor_new');
        $step = $secret ? Totp::match($secret, $request->code) : null;

        // Один и тот же код второй раз не принимается
        if (! $step || ! Cache::add("2fa:{$user->id}:$step", true, 120)) {
            Audit::write('login_failed', null, ['method' => 'second_factor']);

            return back()->withErrors(['code' => 'Неверный код.']);
        }

        if (! $user->two_factor_secret) {
            $user->forceFill(['two_factor_secret' => Crypt::encryptString($secret)])->save();
            $request->session()->forget('second_factor_new');
        }
        $request->session()->put('second_factor', $user->id);
        Audit::write('login', null, ['method' => 'second_factor']);

        return redirect('/admin');
    }
}
