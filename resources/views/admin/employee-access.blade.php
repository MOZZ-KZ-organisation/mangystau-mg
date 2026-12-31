@extends('voyager::master')

@section('page_title', 'Доступ сотрудников')

@section('page_header')
    <h1 class="page-title"><i class="voyager-lock"></i> Доступ сотрудников</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Увольнение</h4>
        <p>«Закрыть доступ» сразу завершает все сеансы, отвязывает телефоны и блокирует пропуск. История сотрудника сохраняется. Планшет без связи узнает о блокировке, когда связь появится.</p>
        <form method="POST" action="{{ route('admin.employee-access.change') }}" class="form-inline">
            @csrf
            <input name="employee_number" class="form-control" style="width: 280px" placeholder="Табельный номер" value="{{ old('employee_number') }}" required>
            <button class="btn btn-danger" name="action" value="block">Закрыть доступ</button>
            <button class="btn btn-success" name="action" value="unblock">Открыть доступ</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Доступ закрыт</th><th>Подразделение</th><th>С какого времени</th></tr></thead>
            <tbody>
                @forelse ($blocked as $u)
                    <tr>
                        <td>{{ $u->name }} ({{ $u->employee_number }})</td>
                        <td>{{ $u->subdivision?->name_ru }}</td>
                        <td>{{ $u->access_blocked_at->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Закрытых доступов нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $blocked->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
