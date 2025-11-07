@php
    use Illuminate\Support\Str;
    $route = request()->route()?->getName();
    $isBrowse = Str::contains($route, 'voyager.surveys.index');
    $isRead = Str::contains($route, ['voyager.surveys.show', 'voyager.surveys.read']);
    $isEdit = Str::contains($route, 'voyager.surveys.edit');
    $data = $data ?? $dataTypeContent ?? null;
    $questions = $data?->questions ?? collect();
@endphp
@if($questions && $questions->count())
    @if($isBrowse)
        @php
            $titles = $questions->pluck('title')->toArray();
            $titlesString = implode(', ', $titles);
            $shortText = Str::limit($titlesString, 40);
        @endphp
        <a href="{{ route('voyager.survey-questions.index', ['survey_id' => $data->id]) }}"
           style="text-decoration:none; color:#208590;">
            <p style="margin:0;">{{ $shortText }}</p>
        </a>
    @elseif($isRead || $isEdit)
        <div style="display:flex; flex-direction:column; gap:4px;">
            @foreach($questions as $question)
                <a href="{{ route('voyager.survey-questions.show', $question->id) }}"
                   style="text-decoration:none; color:#208590;">
                    <p style="margin:0;">{{ Str::limit($question->title, 80) }}</p>
                </a>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет вопросов</span>
@endif
@if(($isRead || $isBrowse || $isEdit) && $data)
    <div style="margin-top:8px;">
        <a href="{{ route('voyager.survey-questions.create', ['survey_id' => $data->id]) }}"
           class="btn btn-sm btn-success">
            Добавить вопрос
        </a>
    </div>
@endif