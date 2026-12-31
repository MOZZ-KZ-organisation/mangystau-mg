@extends('voyager::master')

@section('page_title', 'Кто прошёл инструктаж')

@section('page_header')
    <h1 class="page-title"><i class="voyager-certificate"></i> {{ $briefing->title_ru }}</h1>
    <a href="{{ route('admin.briefing') }}" class="btn btn-default">Назад</a>
@stop

@section('content')
@php $titles = ['pending' => 'Не проходил', 'expired' => 'Срок истёк', 'done' => 'Пройден']; @endphp
<div class="page-content container-fluid">
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger">{{ $error }}</div>
        @endforeach
        @foreach ([null => 'Все', 'missing' => 'Не прошли'] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.briefing.show', array_filter(['briefing' => $briefing->id, 'show' => $key, 'number' => $number])) }}">{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
        <form method="GET" action="{{ route('admin.briefing.show', $briefing) }}" class="form-inline" style="display: inline-block">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-default">Найти</button>
        </form>
        <p>«Не прошли» — кто не проходил или у кого истёк срок. Сотрудников с закрытым доступом там нет.</p>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Табельный номер</th><th>Статус</th><th>Пройден</th><th>Действует до</th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    @php $last = $done->get($user->id); @endphp
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->employee_number }}</td>
                        <td>{{ $titles[$briefing->statusFor($last)] }}</td>
                        <td>{{ $last?->completed_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $briefing->expiresAt($last)?->format('d.m.Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Сотрудников нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $users->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
