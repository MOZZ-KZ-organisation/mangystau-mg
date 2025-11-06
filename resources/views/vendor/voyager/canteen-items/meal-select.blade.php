@php
use App\Models\CanteenMeal;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
$isBrowse = Str::contains(Route::currentRouteName(), ['index', 'browse']);
$isRead = Str::contains(Route::currentRouteName(), ['show', 'read']);
$isEditOrAdd = Str::contains(Route::currentRouteName(), ['edit', 'create']);
$item = $data ?? $dataTypeContent ?? null;
$currentMealId = old('canteen_meal_id') 
    ?? request('canteen_meal_id') 
    ?? ($item->canteen_meal_id ?? null);
$currentMeal = $currentMealId ? CanteenMeal::find($currentMealId) : null;
Log::info('Blade: currentMealId: ' . $currentMealId);
Log::info('Blade: currentMeal object: ', ['meal' => $currentMeal ? $currentMeal->toArray() : null]);
@endphp