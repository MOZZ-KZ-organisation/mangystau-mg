<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="none">
    <title>Подтверждение входа</title>
    <style>
        html, body { height: 100%; margin: 0; }
        body {
            font-family: "Open Sans", Arial, sans-serif; color: #1f2d3d; line-height: 1.5;
            background: #16324f url('{{ Voyager::image(Voyager::setting('admin.bg_image'), voyager_asset('images/bg.jpg')) }}') center / cover fixed;
        }
        .wrap { display: table; width: 100%; height: 100%; }
        .cell { display: table-cell; vertical-align: middle; padding: 24px 12px; }
        .card { max-width: 420px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 32px; box-shadow: 0 12px 40px rgba(0, 0, 0, .35); text-align: center; }
        h1 { font-size: 22px; margin: 0 0 12px; }
        p { margin: 0 0 16px; font-size: 15px; }
        .key { background: #eef5fb; border: 1px solid #cfe2f3; border-radius: 6px; padding: 14px; margin-bottom: 16px; font-size: 14px; }
        .key strong { display: block; font-family: Consolas, monospace; font-size: 18px; margin: 6px 0; }
        input, button { display: block; width: 100%; box-sizing: border-box; border-radius: 6px; font-family: inherit; }
        input { border: 2px solid #9bb4cc; padding: 10px; font-size: 28px; letter-spacing: 10px; text-align: center; margin-bottom: 14px; }
        input:focus { border-color: #1b8fd6; outline: none; }
        button { border: 2px solid #1b8fd6; background: #1b8fd6; color: #fff; padding: 12px; font-size: 16px; font-weight: bold; cursor: pointer; }
        button.secondary { background: #fff; color: #1b8fd6; margin-top: 10px; }
        .error { background: #fdecea; color: #b3261e; border-radius: 6px; padding: 10px; }
    </style>
</head>
<body>
<div class="wrap"><div class="cell"><div class="card">
    <h1>Подтверждение входа</h1>

    @if ($newSecret)
        <p>Первая настройка. Установите Google Authenticator на телефон, нажмите «+» и выберите «Ввести ключ настройки».</p>
        <div class="key">
            Аккаунт: {{ $email }}
            <strong>{{ trim(chunk_split($newSecret, 4, ' ')) }}</strong>
            Тип ключа: по времени
        </div>
    @endif

    <p>Введите 6 цифр из приложения-аутентификатора.</p>
    @error('code') <p class="error">{{ $message }}</p> @enderror

    <form method="POST" action="{{ route('admin.second-factor') }}">
        @csrf
        <input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="\d{6}" maxlength="6" aria-label="Код" required autofocus>
        <button type="submit">Подтвердить</button>
    </form>
    <form method="POST" action="{{ route('voyager.logout') }}">
        @csrf
        <button type="submit" class="secondary">Выйти</button>
    </form>
</div></div></div>
</body>
</html>
