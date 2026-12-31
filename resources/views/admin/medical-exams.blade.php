@extends('voyager::master')

@section('page_title', 'Сроки медосмотров')

@section('page_header')
    <h1 class="page-title"><i class="voyager-calendar"></i> Сроки медосмотров</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Указать срок</h4>
        <p>Сотрудник увидит срок в приложении и получит напоминания за 30, 7 дней и за 1 день. Результаты осмотра и диагнозы сюда не вносите.</p>
        <form method="POST" action="{{ route('admin.medical-exams.store') }}">
            @csrf
            <div class="form-group">
                <textarea name="numbers" class="form-control" rows="3" placeholder="Табельные номера: по одному в строке или через запятую" required>{{ old('numbers', $number) }}</textarea>
            </div>
            <div class="form-inline">
                <label>пройден <input type="date" name="passed_at" class="form-control" value="{{ old('passed_at') }}" max="{{ today()->toDateString() }}"></label>
                <label>следующий — до <input type="date" name="due_at" class="form-control" value="{{ old('due_at') }}" required></label>
                <button class="btn btn-success">Сохранить</button>
            </div>
        </form>
        <p>Новый срок заменяет прежний. Дату пройденного осмотра можно не указывать.</p>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        @foreach ([null => 'Все', 'due' => "Скоро или просрочен ($dueCount)"] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.medical-exams', array_filter(['show' => $key, 'number' => $number])) }}">{{ $label }}</a>
        @endforeach
        <form method="GET" action="{{ route('admin.medical-exams') }}" class="form-inline" style="display: inline-block">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-default">Найти</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Подразделение</th><th>Пройден</th><th>Следующий до</th><th></th></tr></thead>
            <tbody>
                @forelse ($exams as $e)
                    <tr>
                        <td>{{ $e->user->name }} ({{ $e->user->employee_number }})</td>
                        <td>{{ $e->user->subdivision?->name_ru }}</td>
                        <td>{{ $e->passed_at?->format('d.m.Y') ?? '—' }}</td>
                        <td>
                            {{ $e->due_at->format('d.m.Y') }}
                            @if ($e->status() !== 'ok')
                                <span class="label label-{{ $e->status() === 'overdue' ? 'danger' : 'warning' }}">{{ $e->status() === 'overdue' ? 'просрочен' : 'скоро' }}</span>
                            @endif
                        </td>
                        <td><form method="POST" action="{{ route('admin.medical-exams.destroy', $e) }}">@csrf<button class="btn btn-default">Убрать</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Записей нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $exams->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
