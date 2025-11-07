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
        <div style="display:flex; flex-direction:column; gap:6px;">
            @foreach($questions as $question)
                <div>
                    <a href="{{ route('voyager.survey-questions.show', $question->id) }}"
                       style="text-decoration:none; color:#208590; font-weight:500;">
                        {{ $question->text }}
                    </a>
                    @if($question->options && $question->options->count())
                        <ul style="padding-left:1.2rem; margin:4px 0 0 0;">
                            @foreach($question->options as $option)
                                <li>{{ $option->text }}</li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-muted" style="font-size:12px;">Нет вариантов</span>
                    @endif
                </div>
            @endforeach
        </div>
    @elseif($isRead || $isEdit)
        <div style="display:flex; flex-direction:column; gap:10px;">
            @foreach($questions as $question)
                <div>
                    <a href="{{ route('voyager.survey-questions.show', $question->id) }}"
                       style="text-decoration:none; color:#208590; font-weight:500;">
                        {{ $question->text }}
                    </a>
                    @if($question->options && $question->options->count())
                        <ul style="padding-left:1.2rem; margin:4px 0 0 0;">
                            @foreach($question->options as $option)
                                <li>{{ $option->text }}</li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-muted" style="font-size:12px;">Нет вариантов</span>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет вопросов</span>
@endif
@if(($isRead || $isBrowse || $isEdit) && $data)
    <div style="margin-top:12px;">
        <a href="{{ route('voyager.survey-questions.create', ['survey_id' => $data->id]) }}"
           class="btn btn-sm btn-success">
            Добавить вопрос
        </a>
    </div>
@endif