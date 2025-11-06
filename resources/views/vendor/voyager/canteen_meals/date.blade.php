@php
    $isBrowse = Str::contains(Route::currentRouteName(), 'voyager.canteen-meals.index');
    $date = null;
    if($isBrowse){
        $date = $data->date ?? null;
    } else {
        $date = $dataTypeContent->date ?? null;
    }
@endphp
@if(request()->routeIs('voyager.canteen-meals.edit') || request()->routeIs('voyager.canteen-meals.create'))
    <input type="date" name="{{ $row->field }}" class="form-control"
           value="{{ old($row->field, $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : '') }}">
@else
    @if($date)
        {{ \Carbon\Carbon::parse($date)->format('d.m.Y') }}
    @endif
@endif