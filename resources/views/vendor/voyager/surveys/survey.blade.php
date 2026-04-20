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

    $currentSurvey = $currentSurveyId
        ? Survey::find($currentSurveyId)
        : null;
@endphp


{{-- BROWSE / READ --}}
@if($isBrowse || $isRead)

    <span>
        {{ $currentSurvey?->title ?? '—' }}
    </span>


{{-- EDIT / CREATE --}}
@elseif($isEditOrAdd)

    @php
        // сортируем по RU (чтобы не было каши)
        $surveys = Survey::orderBy('title_ru')->get();
    @endphp

    <select class="form-control select2" name="survey_id" id="survey_id">

        <option value="">Выберите анкету</option>

        @foreach($surveys as $survey)

            <option value="{{ $survey->id }}"
                {{ $survey->id == $currentSurveyId ? 'selected' : '' }}>

                {{ $survey->title }}

            </option>

        @endforeach

    </select>

@endif