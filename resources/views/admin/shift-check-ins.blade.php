@extends('voyager::master')

@section('page_title', 'Начало смены')

@section('page_header')
    <h1 class="page-title"><i class="voyager-alarm-clock"></i> Начало смены</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <p>Сотрудник нажимает «Начать смену» в приложении. Отметиться можно за {{ \App\Models\WorkDay::EARLY_HOURS }} часа до начала. Без связи отметка сохраняется на телефоне и приходит позже, поэтому список «Не отметились» может сократиться.</p>
        <form method="GET" action="{{ route('admin.shift-check-ins') }}" class="form-inline">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input type="date" name="date" class="form-control" value="{{ $date }}">
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-primary">Показать</button>
        </form>
        @foreach ([null => 'Отметились', 'late' => 'Опоздали', 'missing' => 'Не отметились'] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.shift-check-ins', array_filter(['show' => $key, 'date' => $date, 'number' => $number])) }}">{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Подразделение</th><th>Начало по графику</th>@if ($show !== 'missing')<th>Отметка</th><th></th>@endif</tr></thead>
            <tbody>
                @forelse ($rows as $r)
                    <tr>
                        <td>{{ $r->user->name }} ({{ $r->user->employee_number }})</td>
                        <td>{{ $r->user->subdivision?->name_ru }}</td>
                        @if ($show === 'missing')
                            <td>{{ $r->starts_at ? substr($r->starts_at, 0, 5) : 'время не указано' }}</td>
                        @else
                            <td>{{ $r->shift_starts_at?->format('H:i') ?? ($r->is_planned ? 'время не указано' : 'нет в графике') }}</td>
                            <td>{{ $r->checked_in_at->format('d.m.Y H:i') }}</td>
                            <td>
                                @if ($r->lateMinutes())<span class="label label-warning">позже на {{ $r->lateMinutes() }} мин</span>@endif
                                @unless ($r->is_planned)<span class="label label-default">вне графика</span>@endunless
                                @if ($r->wasOffline())<span class="label label-info">без связи, получена {{ $r->created_at->format('d.m H:i') }}</span>@endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5">Записей нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $rows->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
