@extends('voyager::master')

@section('page_title', 'Курс')

@section('page_header')
    <h1 class="page-title"><i class="voyager-study"></i> {{ $course->title_ru }}</h1>
    <a href="{{ route('admin.courses') }}" class="btn btn-default">Назад</a>
    <form method="POST" action="{{ route('admin.courses.toggle', $course) }}" style="display: inline">
        @csrf
        <button class="btn btn-{{ $course->is_active ? 'default' : 'success' }}">{{ $course->is_active ? 'Скрыть от сотрудников' : 'Показать сотрудникам' }}</button>
    </form>
@stop

@section('content')
@php $titles = ['pending' => 'Не сдан', 'expired' => 'Срок истёк', 'passed' => 'Сдан']; @endphp
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach

    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Результаты</h4>
        @foreach ([null => 'Все', 'passed' => 'Сдали', 'left' => 'Не сдали'] as $key => $label)
            <a class="btn btn-{{ (string) $show === (string) $key ? 'primary' : 'default' }}" href="{{ route('admin.courses.show', array_filter(['course' => $course->id, 'show' => $key, 'number' => $number])) }}">{{ $label }}</a>
        @endforeach
        <form method="GET" action="{{ route('admin.courses.show', $course) }}" class="form-inline" style="display: inline-block">
            @if ($show)<input type="hidden" name="show" value="{{ $show }}">@endif
            <input name="number" class="form-control" placeholder="Табельный номер" value="{{ $number }}">
            <button class="btn btn-default">Найти</button>
        </form>
        <table class="table table-hover">
            <thead><tr><th>Сотрудник</th><th>Статус</th><th>Сдан</th><th>Действует до</th><th>Попыток</th><th>Последний результат</th><th></th></tr></thead>
            <tbody>
                @forelse ($users as $user)
                    @php
                        $mine = $attempts->get($user->id, collect());
                        $passed = $mine->last(fn ($a) => $a->is_passed);
                        $last = $mine->last();
                    @endphp
                    <tr>
                        <td>{{ $user->name }} ({{ $user->employee_number ?? 'нет номера' }})</td>
                        <td>{{ $titles[$course->statusFor($passed)] }}</td>
                        <td>{{ $passed?->created_at->format('d.m.Y H:i') }}</td>
                        <td>{{ $passed ? ($passed->expires_at?->format('d.m.Y') ?? 'бессрочно') : '' }}</td>
                        <td>{{ $mine->count() }}</td>
                        <td>{{ $last ? "{$last->correct} из {$last->total}" : '' }}</td>
                        <td>
                            @unless ($course->for_all)
                                <form method="POST" action="{{ route('admin.courses.unassign', [$course, $user->id]) }}">@csrf<button class="btn btn-default">Снять</button></form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Никого нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $users->links('pagination::bootstrap-4') }}
        @unless ($course->for_all)
            <form method="POST" action="{{ route('admin.courses.assign', $course) }}">
                @csrf
                <div class="form-group"><label>Назначить сотрудникам: табельные номера через пробел, запятую или с новой строки</label><textarea name="numbers" class="form-control" rows="2" required>{{ old('numbers') }}</textarea></div>
                <button class="btn btn-success">Назначить</button>
            </form>
        @endunless
    </div></div>

    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Вопросы</h4>
        @forelse ($course->questions as $q)
            <div style="margin-bottom: 20px">
                <strong>{{ $loop->iteration }}. {{ $q->text_ru }}</strong> / {{ $q->text_kz }}
                <ul>
                    @foreach ($q->options as $i => $option)
                        <li>{{ $option['ru'] }} / {{ $option['kz'] }} @if ($i === $q->correct)<span class="label label-success">верный</span>@endif</li>
                    @endforeach
                </ul>
                @unless ($course->is_active)
                    <form method="POST" action="{{ route('admin.courses.questions.destroy', [$course, $q]) }}">@csrf<button class="btn btn-default">Удалить вопрос</button></form>
                @endunless
            </div>
        @empty
            <p>Вопросов пока нет.</p>
        @endforelse
        @if ($course->is_active)
            <p>Чтобы изменить вопросы, сначала скройте курс.</p>
        @else
            <form method="POST" action="{{ route('admin.courses.questions', $course) }}">
                @csrf
                <div class="row">
                    <div class="col-md-6 form-group"><label>Новый вопрос (рус.)</label><input name="text_ru" class="form-control" value="{{ old('text_ru') }}" maxlength="1000" required></div>
                    <div class="col-md-6 form-group"><label>Новый вопрос (каз.)</label><input name="text_kz" class="form-control" value="{{ old('text_kz') }}" maxlength="1000" required></div>
                </div>
                <p>Варианты ответа: от 2 до {{ \App\Http\Controllers\CourseAdminController::OPTIONS }}, лишние строки оставьте пустыми. Слева отметьте верный.</p>
                @for ($i = 0; $i < \App\Http\Controllers\CourseAdminController::OPTIONS; $i++)
                    <div class="form-inline" style="margin-bottom: 8px">
                        <input type="radio" name="correct" value="{{ $i }}" @checked(old('correct') === (string) $i) required>
                        <input name="options[{{ $i }}][ru]" class="form-control" style="width: 45%" placeholder="Вариант {{ $i + 1 }} (рус.)" value="{{ old("options.$i.ru") }}" maxlength="500">
                        <input name="options[{{ $i }}][kz]" class="form-control" style="width: 45%" placeholder="Вариант {{ $i + 1 }} (каз.)" value="{{ old("options.$i.kz") }}" maxlength="500">
                    </div>
                @endfor
                <button class="btn btn-success">Добавить вопрос</button>
            </form>
        @endif
    </div></div>

    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Материал и условия</h4>
        <form method="POST" action="{{ route('admin.courses.update', $course) }}" enctype="multipart/form-data">
            @include('admin.course-form', ['course' => $course])
        </form>
    </div></div>
</div>
@stop
