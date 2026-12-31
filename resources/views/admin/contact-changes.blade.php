@extends('voyager::master')

@section('page_title', 'Контакты')

@section('page_header')
    <h1 class="page-title"><i class="voyager-telephone"></i> Контакты сотрудников</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Ждут решения</h4>
        <p>На телефон приходит код для входа. Перед подтверждением убедитесь, что новый номер принадлежит сотруднику.</p>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Телефон</th><th>Почта</th><th>Отправлено</th><th></th></tr></thead>
            <tbody>
                @forelse ($pending as $c)
                    <tr>
                        <td>{{ $c->user->name }}<br><small>{{ $c->user->employee_number }} {{ $c->user->subdivision?->name_ru }}</small></td>
                        @foreach (['phone', 'email'] as $field)
                            <td>
                                @if ($c->$field)
                                    <strong>{{ $c->$field }}</strong><br><small>сейчас: {{ $c->user->$field ?: 'не указано' }}</small>
                                @else
                                    <small>без изменений</small>
                                @endif
                            </td>
                        @endforeach
                        <td>{{ $c->updated_at->format('d.m.Y H:i') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.contact-changes.decide', $c) }}">
                                @csrf
                                <input type="hidden" name="phone" value="{{ $c->phone }}">
                                <input type="hidden" name="email" value="{{ $c->email }}">
                                <button class="btn btn-success" name="status" value="approved">Подтвердить</button>
                                <button class="btn btn-danger" name="status" value="rejected">Отклонить</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Новых изменений нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $pending->links('pagination::bootstrap-4') }}
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Последние решения</h4>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Телефон</th><th>Почта</th><th>Решение</th></tr></thead>
            <tbody>
                @forelse ($decided as $c)
                    <tr>
                        <td>{{ $c->user->name }} ({{ $c->user->employee_number }})</td>
                        <td>{{ $c->phone }}</td>
                        <td>{{ $c->email }}</td>
                        <td>{{ \App\Models\ContactChange::STATUSES[$c->status] }}<br><small>{{ $c->decided_at->format('d.m.Y H:i') }} {{ $c->decider?->name }}</small></td>
                    </tr>
                @empty
                    <tr><td colspan="4">Решений пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@stop
