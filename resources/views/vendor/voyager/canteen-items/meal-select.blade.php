@php
    use App\Models\CanteenMeal;
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;
    $isBrowse = Str::contains(Route::currentRouteName(), ['index', 'browse']);
    $isRead = Str::contains(Route::currentRouteName(), ['show', 'read']);
    $isEditOrAdd = Str::contains(Route::currentRouteName(), ['edit', 'create']);
    $item = $data ?? $dataTypeContent ?? null;
    $currentMealId = old('canteen_meal_id') 
        ?? request('canteen_meal_id') 
        ?? ($item->canteen_meal_id ?? null);
    $currentMeal = $currentMealId ? CanteenMeal::find($currentMealId) : null;
@endphp
@if($isBrowse || $isRead)
    <span>{{ $currentMeal?->meal_info ?? '—' }}</span>
@elseif($isEditOrAdd)
    @php($meals = CanteenMeal::orderBy('date')->orderBy('type')->get())
    <select class="form-control select2" name="canteen_meal_id" id="canteen_meal_id">
        <option value="">Выберите прием пищи</option>
        @foreach($meals as $meal)
            <option value="{{ $meal->id }}" {{ $meal->id == $currentMealId ? 'selected' : '' }}>
                {{ $meal->meal_info ?? '—' }}
            </option>
        @endforeach
    </select>
@endif