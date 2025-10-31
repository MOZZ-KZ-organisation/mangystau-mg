@extends('voyager::master')

@section('content')
<div class="container" style="margin: 20px auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
    <h1 class="page-title">
        <i class="voyager-eye"></i> Просмотр анкеты
    </h1>
    <div class="panel">
        <div class="panel-body" style="padding: 15px;">
            <h3 style="margin-bottom: 10px; color: #222;">{{ $survey->title }}</h3>
            <p style="color: #666;"><strong>Дата создания:</strong> {{ $survey->created_at->format('d.m.Y H:i') }}</p>

            <h4 style="margin-top: 20px; color: #333;">Вопросы:</h4>
            @php
                $questions = json_decode($survey->questions, true);
            @endphp

            @if ($questions)
                <ol style="padding-left: 20px; color: #333;">
                    @foreach ($questions as $index => $q)
                        <li style="margin-bottom: 15px; font-weight: bold;">
                            {{ $q['question'] }}
                            <ul style="list-style: none; padding-left: 15px; margin-top: 5px; color: #333;">
                                @foreach ($q['options'] as $key => $option)
                                    <li><strong>{{ chr(97 + $key) }}.</strong> {{ $option }}</li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ol>
            @endif

            <h4 style="margin-top: 20px; color: #333;">Изображения:</h4>
            @php
                $images = json_decode($survey->images, true);
            @endphp
            @if ($images)
                    @foreach ($images as $image)
                        <img src="{{ asset('storage/' . $image) }}" width="200" class="img-thumbnail" style="border-radius: 6px; border: 1px solid #ddd;">
                    @endforeach
            @else
                <p style="color: #888;">Нет изображений</p>
            @endif
        </div>
    </div>
</div>
@endsection

