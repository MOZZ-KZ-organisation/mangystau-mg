@extends('voyager::master')

@section('page_title', 'Руководители')

@section('page_header')
    <h1 class="page-title"><i class="voyager-people"></i> Руководители</h1>
    <a class="btn btn-primary" href="{{ route('admin.employee-requests') }}">Заявки</a>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Руководители подразделений</h4>
        <p>Согласуют заявки сотрудников подразделения. Пустой номер снимает руководителя.</p>
        <table class="table table-hover">
            <thead><tr><th>Подразделение</th><th>Руководитель</th><th>Табельный номер руководителя</th></tr></thead>
            <tbody>
                @foreach ($subdivisions as $s)
                    <tr>
                        <td>{{ $s->name_ru }}</td>
                        <td>{{ $s->manager?->name ?? 'не назначен' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.managers.subdivision', $s) }}" class="form-inline">
                                @csrf
                                <input name="manager_number" class="form-control" value="{{ $s->manager?->employee_number }}">
                                <button class="btn btn-success">Сохранить</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Личный руководитель</h4>
        <p>Нужен начальникам подразделений и тем, чьи заявки согласует другой человек.</p>
        <form method="POST" action="{{ route('admin.managers.personal') }}" class="form-inline">
            @csrf
            <input name="employee_number" class="form-control" style="width: 280px" placeholder="Табельный номер сотрудника" value="{{ old('employee_number') }}" required>
            <input name="manager_number" class="form-control" style="width: 280px" placeholder="Табельный номер руководителя" value="{{ old('manager_number') }}">
            <button class="btn btn-success">Сохранить</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Руководитель</th></tr></thead>
            <tbody>
                @foreach ($personal as $u)
                    <tr><td>{{ $u->name }} ({{ $u->employee_number }})</td><td>{{ $u->manager?->name }} ({{ $u->manager?->employee_number }})</td></tr>
                @endforeach
            </tbody>
        </table>
        {{ $personal->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
