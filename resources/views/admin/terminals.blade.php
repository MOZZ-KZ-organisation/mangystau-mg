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
            Введите его на планшете в течение {{ \App\Models\Terminal::CODE_MINUTES }} минут. Больше код не покажем. Если здесь сканируют только с телефона, код не нужен.
        </div>
    @endif
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Места и планшеты</h4>
        <p>Блокировка отключает на этом месте и планшет, и сканеры в телефонах. После разблокировки телефоны работают сразу, планшету нужен новый код.</p>
        <p>«Киоск самообслуживания» — планшет, на котором сотрудник по своему QR-пропуску смотрит график, осмотры, инструктажи и СИЗ. Работает только со связью.</p>
        <p>«Допуск к смене» — что делает КПП на входе, если предсменный осмотр не пройден или сотрудник не допущен.</p>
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
            <thead><tr><th>Название</th><th>Тип</th><th>Состояние</th><th>Допуск к смене</th><th>Связь с планшетом</th><th></th></tr></thead>
            <tbody>
                @forelse ($terminals as $t)
                    <tr>
                        <td>{{ $t->name }}</td>
                        <td>{{ \App\Models\Terminal::TYPES[$t->type] }}</td>
                        <td>{{ $t->blocked_at ? 'Заблокирован' : ($t->token_hash ? 'Работает' : 'Без планшета') }}</td>
                        <td>
                            @if ($t->type === 'gate')
                                <form method="POST" action="{{ route('admin.terminals.clearance', $t) }}" class="form-inline">
                                    @csrf
                                    <select name="clearance_rule" class="form-control">
                                        @foreach (\App\Models\Terminal::CLEARANCE_RULES as $key => $label)
                                            <option value="{{ $key }}" @selected($t->clearance_rule === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-default">Сохранить</button>
                                </form>
                            @endif
                        </td>
                        <td>{{ $t->last_seen_at?->format('d.m.Y H:i') ?? 'не было' }}</td>
                        <td>
                            @unless ($t->blocked_at)
                                <form method="POST" action="{{ route('admin.terminals.code', $t) }}" style="display: inline">@csrf<button class="btn btn-default">Новый код</button></form>
                            @endunless
                            <form method="POST" action="{{ route('admin.terminals.toggle', $t) }}" style="display: inline">@csrf<button class="btn btn-{{ $t->blocked_at ? 'default' : 'danger' }}">{{ $t->blocked_at ? 'Разблокировать' : 'Заблокировать' }}</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Мест пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Сканер в телефоне сотрудника</h4>
        <p>У сотрудника в приложении появится «Сканер». Телефон без связи узнает о снятии доступа, когда связь появится, но не дольше чем через {{ \App\Models\ScannerGrant::OFFLINE_HOURS }} часа перестанет сканировать сам.</p>
        <form method="POST" action="{{ route('admin.terminals.scanners') }}" class="form-inline">
            @csrf
            <input name="scanner_number" class="form-control" style="width: 280px" placeholder="Табельный номер" value="{{ old('scanner_number') }}" required>
            <select name="terminal_id" class="form-control" required>
                <option value="">Где сканирует</option>
                @foreach ($terminals->where('type', '!=', 'kiosk') as $t)
                    <option value="{{ $t->id }}" @selected((int) old('terminal_id') === $t->id)>{{ $t->name }} ({{ \App\Models\Terminal::TYPES[$t->type] }})</option>
                @endforeach
            </select>
            <label>по <input type="date" name="until" class="form-control" value="{{ old('until') }}" min="{{ today()->toDateString() }}"></label>
            <button class="btn btn-success">Выдать доступ</button>
            <span>Без даты доступ бессрочный</span>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Место</th><th>Срок</th><th></th></tr></thead>
            <tbody>
                @forelse ($grants as $g)
                    <tr>
                        <td>{{ $g->user->name }} ({{ $g->user->employee_number }})</td>
                        <td>{{ $g->terminal->name }}</td>
                        <td>{{ $g->ends_at ? 'по ' . $g->ends_at->copy()->subSecond()->format('d.m.Y') : 'без срока' }}</td>
                        <td><form method="POST" action="{{ route('admin.terminals.scanners.end', $g) }}">@csrf<button class="btn btn-danger">Снять доступ</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="4">Доступ пока никому не выдан</td></tr>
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
        <h4>Проходы, обеды, осмотры и киоски</h4>
        <p>Решения медпункта видны только в разделе «Медосмотры».</p>
        <a class="btn btn-{{ $onlyProblems ? 'default' : 'primary' }}" href="{{ route('admin.terminals') }}">Все</a>
        <a class="btn btn-{{ $onlyProblems ? 'primary' : 'default' }}" href="{{ route('admin.terminals', ['problems' => 1]) }}">Пропущены без связи по негодному коду</a>
        <table class="table table-hover">
            <thead><tr><th>Время</th><th>Место</th><th>Кто сканировал</th><th>Сотрудник</th><th>Событие</th><th>Результат</th></tr></thead>
            <tbody>
                @forelse ($events as $e)
                    <tr>
                        <td>{{ $e->scanned_at->format('d.m.Y H:i:s') }}</td>
                        <td>{{ $e->terminal->name }}</td>
                        <td>{{ $e->scanned_by ? ($e->scanner->name ?? "№{$e->scanned_by}, удалён") : 'Планшет' }}</td>
                        <td>{{ $e->user ? "{$e->user->name} ({$e->user->employee_number})" : ($e->user_id ? "№{$e->user_id}, удалён" : 'неизвестен') }}</td>
                        <td>{{ $e->terminal->type !== 'gate' ? ['canteen' => 'Обед', 'medical' => 'Осмотр', 'kiosk' => 'Киоск'][$e->terminal->type] : ['in' => 'Вход', 'out' => 'Выход'][$e->direction] ?? 'Проход' }}</td>
                        <td>{{ \App\Models\TerminalEvent::RESULTS[$e->result] }}{{ $e->is_offline ? ', без связи' : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Событий пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $events->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
