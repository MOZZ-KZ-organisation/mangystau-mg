@extends('voyager::master')

@section('page_title', 'Карта объектов')

@section('page_header')
    <h1 class="page-title"><i class="voyager-location"></i> Карта объектов</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>{{ $object ? 'Изменить объект' : 'Новый объект' }}</h4>
        <form method="POST" action="{{ $object ? route('admin.map-objects.update', $object) : route('admin.map-objects.store') }}">
            @csrf
            <div class="row">
                @foreach (['ru' => 'рус.', 'kz' => 'каз.'] as $lang => $label)
                    <div class="col-md-6">
                        <div class="form-group"><label>Название ({{ $label }})</label><input name="name_{{ $lang }}" class="form-control" value="{{ old("name_$lang", $object?->{"name_$lang"}) }}" maxlength="150" required></div>
                        <div class="form-group"><label>Описание ({{ $label }}), необязательно: адрес, как проехать, режим работы</label><textarea name="description_{{ $lang }}" class="form-control" rows="3" maxlength="1000">{{ old("description_$lang", $object?->{"description_$lang"}) }}</textarea></div>
                    </div>
                @endforeach
                <div class="col-md-4 form-group"><label>Вид</label>
                    <select name="type" class="form-control" required>
                        <option value="">Выберите вид</option>
                        @foreach (\App\Models\MapObject::TYPES as $key => $title)
                            <option value="{{ $key }}" @selected(old('type', $object?->type) === $key)>{{ $title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group"><label>Координаты: широта, долгота</label><input name="coordinates" class="form-control" placeholder="43.651234, 51.172345" value="{{ old('coordinates', $object ? "{$object->latitude}, {$object->longitude}" : '') }}" maxlength="60" required></div>
                <div class="col-md-4 form-group"><label>Телефон, необязательно</label><input name="phone" class="form-control" value="{{ old('phone', $object?->phone) }}" maxlength="30"></div>
            </div>
            <p>Координаты можно скопировать из Google Карт: правой кнопкой по точке, затем нажать на числа.</p>
            <button class="btn btn-success">{{ $object ? 'Сохранить' : 'Добавить' }}</button>
            @if ($object)<a class="btn btn-default" href="{{ route('admin.map-objects') }}">Отмена</a>@endif
        </form>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Объекты</h4>
        <table class="table table-hover">
            <thead><tr><th>Название</th><th>Вид</th><th>Телефон</th><th>Сотрудники видят</th><th></th></tr></thead>
            <tbody>
            @forelse ($objects as $o)
                <tr>
                    <td>{{ $o->name_ru }}<br><small>{{ $o->name_kz }}</small></td>
                    <td>{{ \App\Models\MapObject::TYPES[$o->type] ?? $o->type }}</td>
                    <td>{{ $o->phone ?? '—' }}</td>
                    <td>{{ $o->is_active ? 'да' : 'нет' }}</td>
                    <td>
                        <a class="btn btn-default" target="_blank" rel="noopener" href="https://2gis.kz/geo/{{ $o->longitude }},{{ $o->latitude }}">Проверить на карте</a>
                        <a class="btn btn-primary" href="{{ route('admin.map-objects.edit', $o) }}">Изменить</a>
                        <form method="POST" action="{{ route('admin.map-objects.toggle', $o) }}" style="display: inline">@csrf<button class="btn btn-default">{{ $o->is_active ? 'Скрыть' : 'Вернуть' }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Объектов пока нет</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $objects->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
