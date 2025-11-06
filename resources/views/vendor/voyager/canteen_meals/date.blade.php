@php
    $record = $dataTypeContent ?? $data ?? null;
    $date = null;
    if($record) {
        if(is_array($record) || $record instanceof \Illuminate\Support\Collection || $record instanceof \stdClass){
            $date = $record->date ?? ($record['date'] ?? null);
        } else {
            $date = $record->date;
        }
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