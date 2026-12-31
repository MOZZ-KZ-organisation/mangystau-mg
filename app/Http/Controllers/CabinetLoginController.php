<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\Sms;
use App\Support\SmsLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/** Вход в кабинет сотрудника: табельный номер или ИИН и код из SMS, без пароля */
class CabinetLoginController extends Controller
{
    public function show(Request $request)
    {
        return $request->session()->has('cabinet') ? redirect()->route('cabinet.home') : $this->page($request, 'login');
    }

    public function sendCode(Request $request)
    {
        $data = $request->validate(['identifier' => 'required|string|max:20', 'consent' => 'accepted']);
        if (! Sms::available()) {
            return back()->withInput()->withErrors(['sms' => 'x']);
        }
        $identifier = trim($data['identifier']);
        SmsLogin::sendCode($identifier);
        $request->session()->put('cabinet_login', $identifier);

        return redirect()->route('cabinet.code');
    }

    public function code(Request $request)
    {
        return $request->session()->has('cabinet_login') ? $this->page($request, 'code') : redirect()->route('cabinet.login');
    }

    public function confirm(Request $request)
    {
        $session = $request->session();
        if (! $identifier = $session->get('cabinet_login')) {
            return redirect()->route('cabinet.login');
        }
        $code = $request->validate(['code' => 'required|digits:6'])['code'];
        if (! $user = SmsLogin::check($identifier, $code, 'cabinet')) {
            return back()->withErrors(['wrong_code' => 'x']);
        }
        // Согласие отмечено на первом шаге, без него код не отправляется
        SmsLogin::saveConsent($user);
        $session->regenerate();
        $session->forget('cabinet_login');
        $session->put('cabinet', ['user_id' => $user->id, 'seen_at' => now()->timestamp]);
        Audit::write('login', null, ['method' => 'cabinet'], $user->id);

        return redirect()->route('cabinet.home');
    }

    public function logout(Request $request)
    {
        // Вход в админку в этом же браузере не трогаем
        if ($login = $request->session()->pull('cabinet')) {
            Audit::write('logout', null, ['method' => 'cabinet'], $login['user_id']);
        }
        $request->session()->regenerate();

        return redirect()->route('cabinet.login');
    }

    public function language(Request $request, string $lang)
    {
        $request->session()->put('cabinet_lang', $lang);

        return redirect()->back(fallback: route('cabinet.login'));
    }

    private function page(Request $request, string $view)
    {
        App::setLocale($request->session()->get('cabinet_lang', 'ru'));

        return view("cabinet.$view");
    }
}
