@php 
    $record = $dataTypeContent ?? $data ?? null; 
@endphp
@if(!empty($record))
    {{ \Carbon\Carbon::parse($record->date)->format('d.m.Y') }}
@else
    <input type="date" name="{{ $row->field }}" class="form-control" 
           value="{{ old($row->field, optional($record)->date ? $record->date->format('Y-m-d') : '') }}">
@endif