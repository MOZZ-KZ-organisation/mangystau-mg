@extends('voyager::master')

@section('page_title', 'Чаты поддержки')

@section('page_header')
    <h1 class="page-title"><i class="voyager-chat"></i> Чаты поддержки</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <p>Сотрудник получит уведомление о вашем ответе.</p>
        @foreach ([null => 'Ждут ответа', 'all' => 'Все'] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('voyager.support-threads.index', array_filter(['show' => $key, 'number' => $number])) }}">{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
        <form method="GET" action="{{ route('voyager.support-threads.index') }}" class="form-inline" style="display: inline-block">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-default">Найти</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Подразделение</th><th>Последнее сообщение</th><th>Когда</th><th></th></tr></thead>
            <tbody>
                @forelse ($threads as $t)
                    @php($m = $messages[$t->last_id])
                    <tr>
                        <td>{{ $t->user ? "{$t->user->name} ({$t->user->employee_number})" : 'Сотрудник удалён' }}</td>
                        <td>{{ $t->user?->subdivision?->name_ru }}</td>
                        <td>{{ $m->user_id === $t->user_id ? '' : 'Ответ: ' }}{{ Str::limit($m->body ?: 'Фото или видео', 100) }}</td>
                        <td>{{ $m->created_at->format('d.m.Y H:i') }}</td>
                        <td><a class="btn btn-success" href="{{ url("admin/support-threads/$t->id") }}">Открыть чат</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">{{ $show ? 'Чатов нет' : 'Все получили ответ' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $threads->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
