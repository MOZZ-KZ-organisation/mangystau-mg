@php
    $isBrowse = Str::contains(Route::currentRouteName(), 'voyager.canteen-meals.index');
    $isRead   = Str::contains(Route::currentRouteName(), ['voyager.canteen-meals.read','voyager.canteen-meals.show']);
    $date     = null;
    if($isBrowse){
        $date = $data->date;
    }else{
        $date = $dataTypeContent->date;
    }
@endphp
{{ \Carbon\Carbon::parse($date)->format('d.m.Y') }}