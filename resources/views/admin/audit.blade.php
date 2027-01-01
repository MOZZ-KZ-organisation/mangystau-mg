@extends('voyager::master')

@section('page_title', 'Журнал аудита')

@section('page_header')
    <h1 class="page-title"><i class="voyager-logbook"></i> Журнал аудита</h1>
@stop

@section('content')
    @php
        $actions = [
            'login' => 'Вход', 'logout' => 'Выход', 'login_failed' => 'Неудачный вход',
            'created' => 'Создание', 'updated' => 'Изменение', 'deleted' => 'Удаление',
            'admin_access_change' => 'Изменение доступа',
            'app_sections_changed' => 'Разделы приложения',
            'terminal_activated' => 'Подключение терминала',
            'exchange_retry' => 'Повтор обмена',
        ];
    @endphp
    <div class="page-content container-fluid">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <form method="GET" class="form-inline">
                    <select name="action" class="form-control">
                        <option value="">Все действия</option>
                        @foreach ($actions as $key => $title)
                            <option value="{{ $key }}" @selected(request('action') === $key)>{{ $title }}</option>
                        @endforeach
                    </select>
                    <input type="number" name="user_id" class="form-control" placeholder="ID пользователя" value="{{ request('user_id') }}">
                    <button class="btn btn-primary">Показать</button>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Время (UTC{{ now()->format('P') }})</th><th>Пользователь</th><th>Действие</th><th>Объект</th><th>Подробности</th><th>IP</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td>{{ $log->created_at?->format('d.m.Y H:i:s') }}</td>
                                    <td>{{ $log->user?->name ?? '—' }} @if ($log->user_id) (ID {{ $log->user_id }}) @endif</td>
                                    <td>{{ $actions[$log->action] ?? $log->action }}</td>
                                    <td>{{ $log->subject }}</td>
                                    <td style="max-width: 400px; word-break: break-word">{{ $log->details ? json_encode($log->details, JSON_UNESCAPED_UNICODE) : '' }}</td>
                                    <td>{{ $log->ip }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">Записей нет</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $logs->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@stop
