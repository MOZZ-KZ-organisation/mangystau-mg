@extends('voyager::master')

@section('page_title', 'Обучение')

@section('page_header')
    <h1 class="page-title"><i class="voyager-study"></i> Обучение</h1>
@stop

@section('content')
<div class="page-content container-fluid">
    @foreach ($errors->all() as $error)
        <div class="alert alert-danger">{{ $error }}</div>
    @endforeach
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <h4>Курсы</h4>
        <table class="table table-hover">
            <thead><tr><th>Название</th><th>Вопросов</th><th>Кому</th><th>Сотрудники видят</th><th></th></tr></thead>
            <tbody>
                @forelse ($courses as $c)
                    <tr>
                        <td>{{ $c->title_ru }}</td>
                        <td>{{ $c->questions_count }}</td>
                        <td>{{ $c->for_all ? 'всем' : "назначено: {$c->users_count}" }}</td>
                        <td>{{ $c->is_active ? 'да' : 'нет' }}</td>
                        <td><a class="btn btn-primary" href="{{ route('admin.courses.show', $c) }}">Открыть</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5">Курсов пока нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $courses->links('pagination::bootstrap-4') }}
    </div></div>
    <div class="panel panel-bordered"><div class="panel-body">
        <h4>Новый курс</h4>
        <form method="POST" action="{{ route('admin.courses.store') }}" enctype="multipart/form-data">
            @include('admin.course-form', ['course' => null])
        </form>
    </div></div>
</div>
@stop
