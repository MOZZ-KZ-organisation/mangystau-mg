@extends('voyager::auth.master')

@section('pre_css')
    <style>
        /* Страница с ключом длиннее формы входа: не поднимаем её выше экрана */
        body.login .login-container { position: static; margin: 0 auto; padding: 40px 30px; max-width: 440px; }
        .tfa-title { font-size: 20px; font-weight: 700; margin-bottom: 6px; }
        body.login .login-container p.tfa-hint { color: #666; margin-bottom: 18px; text-transform: none; font-weight: 400; font-size: 14px; line-height: 1.5; }
        .tfa-key { background: #f5f8fa; border: 1px solid #e4eaec; border-radius: 4px; padding: 14px; margin-bottom: 18px; }
        .tfa-key strong { display: block; font-family: monospace; font-size: 17px; letter-spacing: 1px; margin: 4px 0; }
        .tfa-code { font-size: 26px !important; letter-spacing: 10px; text-align: center; height: 40px !important; }
        .tfa-logout { background: none; border: 0; color: #777; padding: 0; margin-top: 16px; text-decoration: underline; }
    </style>
@endsection

@section('content')
    <div class="login-container">
        <div class="tfa-title">Подтверждение входа</div>

        @if ($newSecret)
            <p class="tfa-hint">Первая настройка. Установите Google Authenticator на телефон, нажмите «+» и выберите «Ввести ключ настройки».</p>
            <div class="tfa-key">
                Аккаунт: {{ $email }}
                <strong>{{ trim(chunk_split($newSecret, 4, ' ')) }}</strong>
                Тип ключа: по времени
            </div>
        @endif

        <p class="tfa-hint">Введите 6 цифр из приложения-аутентификатора.</p>

        <form method="POST" action="{{ route('admin.second-factor') }}">
            @csrf
            <div class="form-group form-group-default">
                <label for="code">Код</label>
                <div class="controls">
                    <input id="code" name="code" class="form-control tfa-code" inputmode="numeric"
                           autocomplete="one-time-code" pattern="\d{6}" maxlength="6" required autofocus>
                </div>
            </div>
            <button type="submit" class="btn btn-block login-button">Подтвердить</button>
        </form>

        <div style="clear:both"></div>

        @error('code')
            <div class="alert alert-red">{{ $message }}</div>
        @enderror

        <form method="POST" action="{{ route('voyager.logout') }}">
            @csrf
            <button type="submit" class="tfa-logout">Выйти</button>
        </form>
    </div>
@endsection
