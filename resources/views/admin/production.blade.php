@extends('voyager::master')

@section('page_title', 'Суточная добыча')

@section('page_header')
    <h1 class="page-title"><i class="voyager-bar-chart"></i> Суточная добыча</h1>
@stop

@php
    $day = \Illuminate\Support\Carbon::parse($date)->format('d.m.Y');
    $tons = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', ' '), '0'), ',');
@endphp

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Нефть за {{ $day }}, тонн</h4>
        <form method="GET" action="{{ route('admin.production') }}" class="form-inline">
            <label>Другой день <input type="date" name="date" class="form-control" value="{{ $date }}" max="{{ today()->toDateString() }}" required></label>
            <button class="btn btn-default">Открыть</button>
        </form>
        @if ($daySites->isEmpty())
            <p>Сначала добавьте объекты внизу страницы.</p>
        @else
            <form method="POST" action="{{ route('admin.production.store') }}">
                @csrf
                <input type="hidden" name="date" value="{{ $date }}">
                <table class="table">
                    <thead><tr><th>Объект</th><th>Факт</th><th>План, необязательно</th></tr></thead>
                    <tbody>
                    @foreach ($daySites as $site)
                        <tr>
                            <td>{{ $site->name_ru }}</td>
                            @foreach (['fact', 'plan'] as $field)
                                <td><input name="{{ $field }}[{{ $site->id }}]" class="form-control" inputmode="decimal" autocomplete="off" maxlength="12" value="{{ old("$field.$site->id", $records->has($site->id) && $records[$site->id]->{"oil_$field"} !== null ? $tons($records[$site->id]->{"oil_$field"}) : '') }}"></td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <button class="btn btn-success">Сохранить за {{ $day }}</button>
            </form>
            @if ($records->isNotEmpty())
                <form method="POST" action="{{ route('admin.production.destroy') }}" onsubmit="return confirm('Удалить данные за {{ $day }}?')">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date }}">
                    <button class="btn btn-danger">Удалить данные за {{ $day }}</button>
                </form>
            @endif
        @endif
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Внесённые дни</h4>
        <table class="table table-hover">
            <thead><tr><th>День</th><th>Факт, тонн</th><th>План, тонн</th><th>Объектов</th><th></th></tr></thead>
            <tbody>
            @forelse ($days as $d)
                <tr>
                    <td>{{ \Illuminate\Support\Carbon::parse($d->date)->format('d.m.Y') }}</td>
                    <td>{{ $tons($d->fact) }}</td>
                    <td>{{ (int) $d->plans === (int) $d->sites ? $tons($d->plan) : 'не у всех объектов' }}</td>
                    <td>{{ $d->sites }}</td>
                    <td><a class="btn btn-primary" href="{{ route('admin.production', ['date' => $d->date]) }}">Изменить</a></td>
                </tr>
            @empty
                <tr><td colspan="5">Данных пока нет</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $days->links('pagination::bootstrap-4') }}
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Объекты</h4>
        @foreach ($sites as $site)
            <form method="POST" action="{{ route('admin.production.sites.update', $site) }}" class="form-inline">
                @csrf
                <input name="name_ru" class="form-control" value="{{ $site->name_ru }}" maxlength="150" aria-label="Название (рус.)" required>
                <input name="name_kz" class="form-control" value="{{ $site->name_kz }}" maxlength="150" aria-label="Название (каз.)" required>
                <button class="btn btn-primary">Сохранить</button>
                <button class="btn btn-default" formaction="{{ route('admin.production.sites.toggle', $site) }}" formnovalidate>{{ $site->is_active ? 'Убрать из ввода' : 'Вернуть' }}</button>
            </form>
        @endforeach
        <form method="POST" action="{{ route('admin.production.sites') }}" class="form-inline">
            @csrf
            <input name="name_ru" class="form-control" placeholder="Новый объект (рус.)" maxlength="150" required>
            <input name="name_kz" class="form-control" placeholder="Новый объект (каз.)" maxlength="150" required>
            <button class="btn btn-success">Добавить</button>
        </form>
    </div></div>
</div>
@stop
