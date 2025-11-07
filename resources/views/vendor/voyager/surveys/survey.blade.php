@php
    use App\Models\Survey;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;
    $routeName = Route::currentRouteName();
    $isBrowse = Str::contains($routeName, ['index', 'browse']);
    $isRead   = Str::contains($routeName, ['show', 'read']);
    $isEditOrAdd = Str::contains($routeName, ['edit', 'create']);
    $item = $data ?? $dataTypeContent ?? null;
    $currentSurveyId = old('survey_id')
        ?? request('survey_id')
        ?? ($item->survey_id ?? null);
    $currentSurvey = $currentSurveyId ? Survey::find($currentSurveyId) : null;
@endphp
@if($isBrowse || $isRead)
    <span>{{ $currentSurvey?->title ?? '—' }}</span>
@elseif($isEditOrAdd)
    @php($surveys = Survey::orderBy('title')->get())
    <select class="form-control select2" name="survey_id" id="survey_id">
        <option value="">Выберите анкету</option>
        @foreach($surveys as $survey)
            <option value="{{ $survey->id }}" {{ $survey->id == $currentSurveyId ? 'selected' : '' }}>
                {{ $survey->title }}
            </option>
        @endforeach
    </select>
@endif