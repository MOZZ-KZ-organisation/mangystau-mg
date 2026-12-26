@extends('voyager::master')

@section('page_title', 'Заявки сотрудников')

@section('page_header')
    <h1 class="page-title"><i class="voyager-documentation"></i> Заявки сотрудников</h1>
    <a class="btn btn-primary" href="{{ route('admin.managers') }}">Руководители</a>
@stop

@section('content')
<div class="page-content container-fluid">
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <a class="btn btn-{{ $status ? 'default' : 'primary' }}" href="{{ route('admin.employee-requests') }}">Все</a>
        @foreach (\App\Models\EmployeeRequest::STATUSES as $key => $label)
            <a class="btn btn-{{ $status === $key ? 'primary' : 'default' }}" href="{{ route('admin.employee-requests', ['status' => $key]) }}">{{ $label }}</a>
        @endforeach
        <table class="table table-hover">
            <thead><tr><th>№</th><th>Сотрудник</th><th>Заявка</th><th>Даты</th><th>Комментарий</th><th>Статус</th><th>Решение</th></tr></thead>
            <tbody>
                @forelse ($requests as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        <td>{{ $r->user->name }}<br><small>{{ $r->user->employee_number }} {{ $r->user->subdivision?->name_ru }}</small></td>
                        <td>{{ \App\Models\EmployeeRequest::TYPES[$r->type] }}<br><small>{{ \App\Models\EmployeeRequest::CERTIFICATES[$r->certificate_type] ?? '' }}</small></td>
                        <td>{{ $r->start_date?->format('d.m.Y') }}@if ($r->end_date?->ne($r->start_date)) – {{ $r->end_date->format('d.m.Y') }}@endif</td>
                        <td>{{ $r->comment }}</td>
                        <td>{{ \App\Models\EmployeeRequest::STATUSES[$r->status] }}</td>
                        <td>{{ $r->decider?->name }}<br><small>{{ $r->decision_comment }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="7">Заявок пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $requests->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
