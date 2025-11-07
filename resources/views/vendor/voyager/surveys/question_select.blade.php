@php
    use App\Models\SurveyQuestion;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;
    $routeName = Route::currentRouteName();
    $isBrowse = Str::contains($routeName, ['index', 'browse']);
    $isRead   = Str::contains($routeName, ['show', 'read']);
    $isEditOrAdd = Str::contains($routeName, ['edit', 'create']);
    $item = $data ?? $dataTypeContent ?? null;
    $currentQuestionId = old('survey_question_id')
        ?? request('survey_question_id')
        ?? ($item->survey_question_id ?? null);
    $currentQuestion = $currentQuestionId ? SurveyQuestion::find($currentQuestionId) : null;
@endphp
@if($isBrowse || $isRead)
    <span>{{ $currentQuestion?->text ?? '—' }}</span>
@elseif($isEditOrAdd)
    @php
        $questions = SurveyQuestion::orderBy('id','desc')->get();
    @endphp
    <select class="form-control select2" name="survey_question_id" id="survey_question_id">
        <option value="">Выберите вопрос</option>
        @foreach($questions as $question)
            <option value="{{ $question->id }}" {{ $question->id == $currentQuestionId ? 'selected' : '' }}>
                {{ Str::limit($question->text, 80) }}
            </option>
        @endforeach
    </select>
@endif