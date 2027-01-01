@extends('voyager::master')

@section('page_title', 'Разделы приложения')

@section('page_header')
    <h1 class="page-title"><i class="voyager-phone"></i> Разделы приложения</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body">
        <p>Отметьте, какие разделы видит роль в приложении и кабинете сотрудника. Новая версия приложения не нужна.</p>
        <ul>
            <li>Закрытый раздел исчезает, когда сотрудник обновит главный экран или откроет приложение заново. Данные сервер перестаёт отдавать сразу.</li>
            <li>Если у сотрудника несколько ролей, он видит раздел, открытый хотя бы в одной из них.</li>
            <li>SOS, пропуск и талон, охрана труда, чат с поддержкой и профиль открыты всегда.</li>
        </ul>
        <form method="GET" action="{{ route('admin.app-sections') }}" class="form-inline" style="margin: 20px 0">
            <label for="role">Роль</label>
            <select id="role" name="role" class="form-control" style="min-width: 280px" onchange="this.form.submit()">
                @foreach ($roles as $r)
                    <option value="{{ $r->id }}" @selected($r->is($role))>{{ $r->display_name }}{{ isset($counts[$r->id]) ? " — закрыто: {$counts[$r->id]}" : '' }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-default">Показать</button></noscript>
        </form>
        <form method="POST" action="{{ route('admin.app-sections.update', $role->id) }}">
            @csrf
            <h4>{{ $role->display_name }}</h4>
            <div style="columns: 300px 3">
                @foreach (App\Support\AppSections::ALL as $key => $title)
                    <label style="display: block; break-inside: avoid; font-weight: normal; padding: 6px 0; margin: 0; cursor: pointer">
                        <input type="checkbox" name="open[]" value="{{ $key }}" @checked(! in_array($key, $hidden, true))> {{ $title }}
                    </label>
                @endforeach
            </div>
            <button class="btn btn-primary">Сохранить</button>
        </form>
    </div></div>
</div>
@stop
