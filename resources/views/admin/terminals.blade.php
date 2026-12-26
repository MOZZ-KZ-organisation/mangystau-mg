@extends('voyager::master')

@section('page_title', 'Терминалы')

@section('page_header')
    <h1 class="page-title"><i class="voyager-laptop"></i> Терминалы</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    @if ($code = session('terminal_code'))
        <div class="alert alert-info">
            Код для планшета «{{ $code['name'] }}»: <strong style="font-size: 24px; letter-spacing: 3px">{{ $code['code'] }}</strong><br>
            Введите его на планшете в течение {{ \App\Models\Terminal::CODE_MINUTES }} минут. Больше код не покажем.
        </div>
    @endif
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Планшеты</h4>
        <form method="POST" action="{{ route('admin.terminals.store') }}" class="form-inline">
            @csrf
            <input name="name" class="form-control" style="width: 280px" placeholder="Название, например КПП-1" value="{{ old('name') }}" maxlength="100" required>
            <select name="type" class="form-control">
                @foreach (\App\Models\Terminal::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-success">Добавить</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Название</th><th>Тип</th><th>Состояние</th><th>Последняя связь</th><th></th></tr></thead>
            <tbody>
                @forelse ($terminals as $t)
                    <tr>
                        <td>{{ $t->name }}</td>
                        <td>{{ \App\Models\Terminal::TYPES[$t->type] }}</td>
                        <td>{{ $t->blocked_at ? 'Заблокирован' : ($t->token_hash ? 'Работает' : 'Ждёт код') }}</td>
                        <td>{{ $t->last_seen_at?->format('d.m.Y H:i') ?? 'не было' }}</td>
                        <td>
                            @unless ($t->blocked_at)
                                <form method="POST" action="{{ route('admin.terminals.code', $t) }}" style="display: inline">@csrf<button class="btn btn-default">Новый код</button></form>
                            @endunless
                            <form method="POST" action="{{ route('admin.terminals.toggle', $t) }}" style="display: inline">@csrf<button class="btn btn-{{ $t->blocked_at ? 'default' : 'danger' }}">{{ $t->blocked_at ? 'Разблокировать' : 'Заблокировать' }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Планшетов пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Пропуск сотрудника</h4>
        <p>«Телефон утерян» отвязывает все телефоны сотрудника. «Заблокировать» запрещает проход и обеды до разблокировки. Планшет без связи узнает об этом, когда связь появится.</p>
        <form method="POST" action="{{ route('admin.terminals.pass') }}" class="form-inline">
            @csrf
            <input name="employee_number" class="form-control" style="width: 280px" placeholder="Табельный номер" value="{{ old('employee_number') }}" required>
            <button class="btn btn-default" name="action" value="lost">Телефон утерян</button>
            <button class="btn btn-danger" name="action" value="block">Заблокировать</button>
            <button class="btn btn-success" name="action" value="unblock">Разблокировать</button>
        </form>
        @if ($blocked->isNotEmpty())
            <table class="table table-hover">
                <thead><tr><th>Заблокированные</th><th>С какого времени</th></tr></thead>
                <tbody>
                    @foreach ($blocked as $u)
                        <tr><td>{{ $u->name }} ({{ $u->employee_number }})</td><td>{{ $u->pass_blocked_at->format('d.m.Y H:i') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Проходы и обеды</h4>
        <a class="btn btn-{{ $onlyProblems ? 'default' : 'primary' }}" href="{{ route('admin.terminals') }}">Все</a>
        <a class="btn btn-{{ $onlyProblems ? 'primary' : 'default' }}" href="{{ route('admin.terminals', ['problems' => 1]) }}">Пропущены без связи по негодному коду</a>
        <table class="table table-hover">
            <thead><tr><th>Время</th><th>Планшет</th><th>Сотрудник</th><th>Событие</th><th>Результат</th></tr></thead>
            <tbody>
                @forelse ($events as $e)
                    <tr>
                        <td>{{ $e->scanned_at->format('d.m.Y H:i:s') }}</td>
                        <td>{{ $e->terminal->name }}</td>
                        <td>{{ $e->user ? "{$e->user->name} ({$e->user->employee_number})" : ($e->user_id ? "№{$e->user_id}, удалён" : 'неизвестен') }}</td>
                        <td>{{ $e->terminal->type === 'canteen' ? 'Обед' : ['in' => 'Вход', 'out' => 'Выход'][$e->direction] ?? 'Проход' }}</td>
                        <td>{{ \App\Models\TerminalEvent::RESULTS[$e->result] }}{{ $e->is_offline ? ', без связи' : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Событий пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $events->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
