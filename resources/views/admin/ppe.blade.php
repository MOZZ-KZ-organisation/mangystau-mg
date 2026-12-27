@extends('voyager::master')

@section('page_title', 'СИЗ')

@section('page_header')
    <h1 class="page-title"><i class="voyager-umbrella"></i> Средства защиты (СИЗ)</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Выдать</h4>
        @if ($types->where('is_active', true)->isEmpty())
            <p>Сначала добавьте виды СИЗ внизу страницы.</p>
        @else
            <form method="POST" action="{{ route('admin.ppe.store') }}" class="form-inline">
                @csrf
                <input name="employee_number" class="form-control" placeholder="Табельный номер" value="{{ old('employee_number', $number) }}" required>
                <select name="ppe_type_id" class="form-control" required>
                    <option value="">Вид СИЗ</option>
                    @foreach ($types->where('is_active', true) as $t)
                        <option value="{{ $t->id }}" @selected((int) old('ppe_type_id') === $t->id)>{{ $t->name_ru }}</option>
                    @endforeach
                </select>
                <input name="size" class="form-control" style="width: 100px" placeholder="Размер" value="{{ old('size') }}" maxlength="20">
                <label>штук <input type="number" name="quantity" class="form-control" style="width: 80px" value="{{ old('quantity', 1) }}" min="1" max="100" required></label>
                <label>выдано <input type="date" name="issued_at" class="form-control" value="{{ old('issued_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                <label>заменить <input type="date" name="replace_at" class="form-control" value="{{ old('replace_at') }}"></label>
                <button class="btn btn-success">Выдать</button>
            </form>
            <p>Если дату замены не указать, она посчитается по сроку службы.</p>
        @endif
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Выданные</h4>
        @foreach ([null => 'У сотрудников', 'due' => "Пора менять ($dueCount)", 'closed' => 'Списанные'] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.ppe', array_filter(['show' => $key, 'number' => $number])) }}">{{ $label }}</a>
        @endforeach
        <form method="GET" action="{{ route('admin.ppe') }}" class="form-inline" style="display: inline-block">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-default">Найти</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>СИЗ</th><th>Размер</th><th>Штук</th><th>Выдано</th><th>Заменить</th><th></th></tr></thead>
            <tbody>
                @forelse ($issues as $i)
                    <tr>
                        <td>{{ $i->user ? "{$i->user->name} ({$i->user->employee_number})" : "№{$i->user_id}, удалён" }}</td>
                        <td>{{ $i->type->name_ru }}</td>
                        <td>{{ $i->size ?? '—' }}</td>
                        <td>{{ $i->quantity }}</td>
                        <td>{{ $i->issued_at->format('d.m.Y') }}</td>
                        <td>
                            {{ $i->replace_at?->format('d.m.Y') ?? 'до износа' }}
                            @if (! $i->closed_at && $i->status() !== 'ok')
                                <span class="label label-{{ $i->status() === 'overdue' ? 'danger' : 'warning' }}">{{ $i->status() === 'overdue' ? 'просрочено' : 'скоро' }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($i->closed_at)
                                Списано {{ $i->closed_at->format('d.m.Y') }}
                            @else
                                @if ($i->user)
                                    <form method="POST" action="{{ route('admin.ppe.replace', $i) }}" style="display: inline">@csrf<button class="btn btn-success">Заменить на новое</button></form>
                                @endif
                                <form method="POST" action="{{ route('admin.ppe.close', $i) }}" style="display: inline">@csrf<button class="btn btn-default">Списать</button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Записей нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $issues->links('pagination::bootstrap-4') }}
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Виды СИЗ</h4>
        <form method="POST" action="{{ route('admin.ppe.types') }}" class="form-inline">
            @csrf
            <input name="name_ru" class="form-control" placeholder="Название (рус.)" value="{{ old('name_ru') }}" maxlength="150" required>
            <input name="name_kz" class="form-control" placeholder="Название (каз.)" value="{{ old('name_kz') }}" maxlength="150" required>
            <label>служит месяцев <input type="number" name="months" class="form-control" style="width: 90px" value="{{ old('months') }}" min="1" max="240"></label>
            <button class="btn btn-success">Добавить</button>
            <span>Пустой срок — до износа</span>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Название</th><th>Срок службы</th><th></th></tr></thead>
            <tbody>
                @forelse ($types as $t)
                    <tr>
                        <td>{{ $t->name_ru }} / {{ $t->name_kz }}</td>
                        <td>{{ $t->months ? "{$t->months} мес." : 'до износа' }}</td>
                        <td><form method="POST" action="{{ route('admin.ppe.types.toggle', $t) }}">@csrf<button class="btn btn-default">{{ $t->is_active ? 'Скрыть' : 'Вернуть' }}</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="3">Видов пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@stop
