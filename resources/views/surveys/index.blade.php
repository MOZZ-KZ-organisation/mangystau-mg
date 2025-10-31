@extends('voyager::master')

@section('content')
<div class="container">
    <h1 class="page-title"><i class="voyager-list"></i> Анкетирования</h1>
    <div class="page-content panel">
        <div class="panel-body">
    <a href="{{ route('surveys.create') }}" class="btn btn-success btn-add-new mb-3">
        <i class="voyager-plus"></i>
        <span>Создать анкету</span>
    </a>
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Название</th>
                <th>Дата создания</th>
                <th>Изображения</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @foreach($surveys as $survey)
            <tr>
                <td>{{ $survey->title }}</td>
                <td>{{ $survey->created_at->format('d.m.Y H:i') }}</td>
                <td>
                    @php
                        $images = json_decode($survey->images, true);
                    @endphp
                    @if ($images)
                        @foreach ($images as $image)
                            <img src="{{ asset('storage/' . $image) }}" width="50">
                        @endforeach
                    @endif
                </td>                
                <td>
                    <a href="{{ route('surveys.show', $survey) }}" class="btn btn-warning btn-sm"><i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">Посмотреть</span></a>
                    <a href="{{ route('surveys.edit', $survey) }}" class="btn btn-primary btn-sm"><i class="voyager-edit"></i> <span class="hidden-xs hidden-sm"> Изменить</span></a>
                    <form action="{{ route('surveys.destroy', $survey) }}" method="POST" style="display:inline;">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"><i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">Удалить</span></button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    </div>
</div>
@endsection
