@extends('voyager::master')

@section('page_title', 'Инструктажи')

@section('page_header')
    <h1 class="page-title"><i class="voyager-certificate"></i> Инструктажи</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    <div class="panel panel-bordered"><div class="panel-body">
        @foreach ($errors->all() as $error)
            <div class="alert alert-danger">{{ $error }}</div>
        @endforeach
        <form method="POST" action="{{ route('admin.briefing.store') }}">
            @csrf
            @foreach (['title_ru' => 'Название (рус.)', 'title_kz' => 'Название (каз.)'] as $field => $label)
                <div class="form-group"><label>{{ $label }}</label><input name="{{ $field }}" class="form-control" value="{{ old($field) }}" required></div>
            @endforeach
            @foreach (['content_ru' => 'Текст (рус.)', 'content_kz' => 'Текст (каз.)'] as $field => $label)
                <div class="form-group"><label>{{ $label }}</label><textarea name="{{ $field }}" class="form-control" rows="5" required>{{ old($field) }}</textarea></div>
            @endforeach
            <div class="form-group"><label>Срок действия, дней (пусто — бессрочно)</label><input type="number" name="valid_days" class="form-control" value="{{ old('valid_days') }}"></div>
            <button class="btn btn-success">Добавить</button>
        </form>
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Название</th><th>Срок, дней</th><th>Показывается</th><th></th></tr></thead>
            <tbody>
                @forelse ($briefings as $b)
                    <tr>
                        <td>{{ $b->title_ru }}</td>
                        <td>{{ $b->valid_days ?? 'бессрочно' }}</td>
                        <td>{{ $b->is_active ? 'да' : 'нет' }}</td>
                        <td>
                            <a class="btn btn-primary" href="{{ route('admin.briefing.show', $b) }}">Кто прошёл</a>
                            <form method="POST" action="{{ route('admin.briefing.toggle', $b) }}" style="display:inline">
                                @csrf
                                <button class="btn btn-default">{{ $b->is_active ? 'Скрыть' : 'Показать' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Инструктажей пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $briefings->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop
