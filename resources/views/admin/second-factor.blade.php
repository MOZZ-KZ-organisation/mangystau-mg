<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Подтверждение входа</title>
    <style>
        body { font-family: sans-serif; max-width: 26rem; margin: 3rem auto; padding: 0 1rem; line-height: 1.5; }
        input, button { font-size: 1.2rem; padding: .5rem; width: 100%; box-sizing: border-box; margin-bottom: .75rem; }
        code { font-size: 1.1rem; word-break: break-all; }
    </style>
</head>
<body>
    <h2>Подтверждение входа</h2>
    @if ($newSecret)
        <p>Первый вход. Установите Google Authenticator, нажмите «+», выберите «Ввести ключ настройки» и введите:</p>
        <p>Аккаунт: <code>{{ $email }}</code><br>Ключ: <code>{{ trim(chunk_split($newSecret, 4, ' ')) }}</code><br>Тип: по времени</p>
    @endif
    <p>Введите 6 цифр из приложения-аутентификатора.</p>
    @error('code') <p style="color:#c00">{{ $message }}</p> @enderror
    <form method="POST" action="{{ route('admin.second-factor') }}">
        @csrf
        <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus>
        <button>Подтвердить</button>
    </form>
    <form method="POST" action="{{ route('voyager.logout') }}">
        @csrf
        <button>Выйти</button>
    </form>
</body>
</html>
