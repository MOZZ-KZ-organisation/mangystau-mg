@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="none">
    <title>@yield('title') — {{ $t('title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.5 Arial, sans-serif; color: #18181d; background: #f3f4f8; }
        a { color: #0b3862; }
        header { background: #0b3862; color: #fff; }
        header a { color: #fff; text-decoration: none; }
        .bar { max-width: 1000px; margin: 0 auto; padding: 0 16px; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 16px; }
        .brand { font-weight: bold; font-size: 18px; padding: 14px 0; margin-right: auto; }
        nav { background: #fff; border-bottom: 1px solid #dfe3ec; }
        nav .bar { gap: 0 18px; }
        nav a { padding: 10px 0; white-space: nowrap; text-decoration: none; border-bottom: 3px solid transparent; }
        nav a.on { border-color: #d81c35; font-weight: bold; }
        main { max-width: 1000px; margin: 0 auto; padding: 20px 16px 48px; }
        main.narrow { max-width: 440px; padding-top: 40px; }
        h1 { font-size: 26px; margin: 0 0 16px; }
        h2 { font-size: 19px; margin: 0 0 10px; }
        .card { background: #fff; border-radius: 12px; padding: 18px; margin-bottom: 16px; overflow-wrap: anywhere; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; margin-bottom: 16px; }
        .grid .card { margin: 0; }
        .scroll { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e6e9f0; vertical-align: top; overflow-wrap: normal; }
        th, .muted { color: #5b6470; font-size: 14px; font-weight: normal; }
        .nowrap { white-space: nowrap; }
        tr.today { background: #eaf2fb; }
        .text { white-space: pre-line; margin: 8px 0; }
        p { margin: 0 0 8px; }
        label { display: block; margin-bottom: 14px; }
        label.check { display: flex; gap: 10px; align-items: flex-start; }
        label.check input { margin-top: 5px; }
        input:not([type=checkbox]), select, textarea { display: block; width: 100%; font: inherit; padding: 10px; margin-top: 4px; border: 1px solid #8a94a3; border-radius: 8px; background: #fff; }
        button, .button { display: inline-block; font: inherit; font-weight: bold; padding: 10px 18px; border: 2px solid #0b3862; border-radius: 8px; background: #0b3862; color: #fff; cursor: pointer; text-decoration: none; }
        button.light, .button.light { background: #fff; color: #0b3862; }
        header button { background: none; border: 0; padding: 0; font-weight: normal; }
        :focus-visible { outline: 3px solid #f76c10; outline-offset: 2px; }
        .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; }
        .tag { display: inline-block; font-size: 14px; padding: 2px 10px; border-radius: 10px; background: #e6e9f0; }
        .tag.good { background: #d8f3e3; color: #0c5a30; } .tag.warn { background: #ffe9c9; color: #6e4300; } .tag.bad { background: #fde0e4; color: #9c1024; }
        .note { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
        .note.good { background: #d8f3e3; } .note.bad { background: #fde0e4; } .note.warn { background: #ffe9c9; }
    </style>
</head>
<body>
<header><div class="bar">
    <a class="brand" href="{{ route('cabinet.home') }}">{{ $t('title') }}</a>
    @foreach (['kk' => 'Қазақша', 'ru' => 'Русский'] as $lang => $name)
        @if (app()->getLocale() !== $lang)<a href="{{ route('cabinet.language', $lang) }}" lang="{{ $lang }}">{{ $name }}</a>@endif
    @endforeach
    @hasSection('guest') @else
        <form method="POST" action="{{ route('cabinet.logout') }}">@csrf<button>{{ $t('logout') }}</button></form>
    @endif
</div></header>
@hasSection('guest') @else
    @php($hidden = App\Support\AppSections::hiddenFor(auth()->user()))
    <nav><div class="bar">
        @foreach (['home' => null, 'schedule' => 'work_schedule', 'requests' => 'requests', 'briefings' => null, 'announcements' => 'announcements'] as $page => $section)
            @continue(in_array($section, $hidden, true))
            <a href="{{ route("cabinet.$page") }}" @if (request()->routeIs("cabinet.$page")) class="on" aria-current="page" @endif>{{ $t($page) }}</a>
        @endforeach
    </div></nav>
@endif
<main class="@yield('width')">
    <h1>@yield('title')</h1>
    @if (session('done'))<div class="note good" role="status">{{ $t('done_' . session('done')) }}</div>@endif
    @foreach ($errors->keys() as $key)
        <div class="note bad" role="alert">{{ $t(Lang::has("cabinet::t.error_$key") ? "error_$key" : 'error_other') }}</div>
    @endforeach
    @yield('content')
</main>
</body>
</html>
