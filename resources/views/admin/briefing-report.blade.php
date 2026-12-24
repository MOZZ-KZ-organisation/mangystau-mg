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
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Табельный номер</th><th>Статус</th><th>Пройден</th><th>Действует до</th></tr></thead>
            <tbody>
                @foreach ($users as $user)
                    @php $last = $done->get($user->id); @endphp
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->employee_number }}</td>
                        <td>{{ $titles[$briefing->statusFor($last)] }}</td>
                        <td>{{ $last?->completed_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $briefing->expiresAt($last)?->format('d.m.Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $users->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
