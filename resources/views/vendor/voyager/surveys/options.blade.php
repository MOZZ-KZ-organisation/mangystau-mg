@php
    use Illuminate\Support\Str;
    $route = request()->route()?->getName();
    $isBrowse = Str::contains($route, 'voyager.survey-questions.index');
    $isRead   = Str::contains($route, ['voyager.survey-questions.show', 'voyager.survey-questions.read']);
    $isEdit   = Str::contains($route, 'voyager.survey-questions.edit');
    $data  = $data ?? $dataTypeContent ?? null;
    $options = $data?->options ?? collect();
@endphp
@if($options && $options->count())
    @if($isBrowse)
        @php
            $texts = $options->pluck('text')->toArray();
            $str = Str::limit(implode(', ', $texts), 40);
        @endphp
        <a href="{{ route('voyager.survey-question-options.index', ['survey_question_id' => $data->id]) }}"
           style="text-decoration:none; color:#208590;">
            <p style="margin:0;">{{ $str }}</p>
        </a>
    @elseif($isRead || $isEdit)
        <div style="display:flex; flex-direction:column; gap:4px;">
            @foreach($options as $option)
                <a href="{{ route('voyager.survey-question-options.show', $option->id) }}"
                   style="text-decoration:none; color:#208590;">
                    <p style="margin:0;">{{ Str::limit($option->text, 50) }}</p>
                </a>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет вариантов</span>
@endif
@if(($isRead || $isBrowse || $isEdit) && $data)
    <div style="margin-top:8px;">
        <a href="{{ route('voyager.survey-question-options.create', ['survey_question_id' => $data->id]) }}"
           class="btn btn-sm btn-success">
            Добавить вариант
        </a>
    </div>
@endif