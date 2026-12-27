@extends('voyager::master')

@section('page_title', 'Медосмотры')

@section('page_header')
    <h1 class="page-title"><i class="voyager-heart"></i> Предсменные осмотры</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <p>Осмотр вносит медработник в приложении: «Сканер» → медпункт. Место и доступ добавляют в разделе «Терминалы». Допуск действует {{ \App\Support\Clearance::HOURS }} часов, при повторном осмотре действует последний. Диагнозы и показатели система не хранит.</p>
        <form method="GET" action="{{ route('admin.medical-checks') }}" class="form-inline">
            <input type="date" name="date" class="form-control" value="{{ $date }}">
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <select name="decision" class="form-control">
                <option value="">Все решения</option>
                @foreach (\App\Support\Clearance::DECISIONS as $key => $label)
                    <option value="{{ $key }}" @selected($decision === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button class="btn btn-primary">Показать</button>
        </form>
        <p>
            @foreach (\App\Support\Clearance::DECISIONS as $key => $label)
                {{ $label }}: <strong>{{ $counts[$key] ?? 0 }}</strong>@unless ($loop->last), @endunless
            @endforeach
        </p>
        <table class="table table-hover">
            <thead><tr><th>Время</th><th>Сотрудник</th><th>Решение</th><th>Медпункт</th><th>Кто осмотрел</th></tr></thead>
            <tbody>
                @forelse ($checks as $c)
                    <tr>
                        <td>{{ $c->scanned_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $c->user ? "{$c->user->name} ({$c->user->employee_number})" : "№{$c->user_id}, удалён" }}</td>
                        <td><span class="label label-{{ $c->decision === \App\Support\Clearance::ALLOWED ? 'success' : 'danger' }}">{{ \App\Support\Clearance::DECISIONS[$c->decision] }}</span></td>
                        <td>{{ $c->terminal->name }}</td>
                        <td>{{ $c->scanned_by ? ($c->scanner->name ?? "№{$c->scanned_by}, удалён") : 'Планшет' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">За этот день осмотров нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $checks->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
