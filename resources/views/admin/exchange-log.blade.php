@extends('voyager::master')

@section('page_title', 'Журнал обменов')

@section('page_header')
    <h1 class="page-title"><i class="voyager-refresh"></i> Журнал обменов</h1>
@stop

@section('content')
@php($labels = ['waiting' => 'default', 'sent' => 'success', 'failed' => 'danger'])
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        @if ($connected)
            <p>Приложение передаёт в ERP заявки, решения по ним, отметки о начале смены и подтверждённые контакты. Если связи нет, отправка повторяется сама около двух дней. Потом запись получает статус «Ошибка», и её нужно отправить вручную.</p>
        @else
            <p><span class="label label-warning">ERP не подключена</span> Данные пока никуда не передаются. Журнал заполнится после подключения.</p>
        @endif
        <div style="margin: 15px 0">
            @foreach ([null => 'Все'] + App\Models\ExchangeRecord::STATUSES as $key => $label)
                <a class="btn btn-{{ (string) $status === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.exchange-log', array_filter(['status' => $key, 'kind' => $kind])) }}">{{ $label }} ({{ $key ? $counts[$key] ?? 0 : $counts->sum() }})</a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.exchange-log') }}" class="form-inline" style="display: inline-block">
            @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
            <select name="kind" class="form-control">
                <option value="">Все данные</option>
                @foreach (App\Models\ExchangeRecord::KINDS as $key => [$title])
                    <option value="{{ $key }}" @selected($kind === $key)>{{ $title }}</option>
                @endforeach
            </select>
            <button class="btn btn-default">Показать</button>
        </form>
        @if ($counts['failed'] ?? 0)
            <form method="POST" action="{{ route('admin.exchange-log.retry') }}" style="display: inline-block">
                @csrf
                <button class="btn btn-primary">Отправить все ошибки ещё раз</button>
            </form>
        @endif
        <table class="table table-hover">
            <thead><tr><th>Создано</th><th>Система</th><th>Данные</th><th>Статус</th><th>Попыток</th><th>Подробности</th><th></th></tr></thead>
            <tbody>
                @forelse ($records as $r)
                    <tr>
                        <td>{{ $r->created_at->format('d.m.Y H:i') }}</td>
                        <td>→ {{ App\Models\ExchangeRecord::SYSTEMS[$r->system] ?? $r->system }}</td>
                        <td>{{ App\Models\ExchangeRecord::KINDS[$r->kind][0] ?? $r->kind }} №{{ $r->subject_id }}</td>
                        <td><span class="label label-{{ $labels[$r->status] }}">{{ App\Models\ExchangeRecord::STATUSES[$r->status] }}</span></td>
                        <td>{{ $r->attempts }}</td>
                        <td style="max-width: 360px; word-break: break-word">
                            @if ($r->sent_at)Передано {{ $r->sent_at->format('d.m.Y H:i') }}@endif
                            {{ $r->error }}
                            @if ($r->error && $r->status === 'waiting')<br><small>Следующая попытка {{ $r->next_attempt_at->format('d.m.Y H:i') }}</small>@endif
                        </td>
                        <td>
                            @if ($r->canRetry())
                                <form method="POST" action="{{ route('admin.exchange-log.retry') }}">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $r->id }}">
                                    <button class="btn btn-sm btn-default">Отправить ещё раз</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Записей нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $records->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
