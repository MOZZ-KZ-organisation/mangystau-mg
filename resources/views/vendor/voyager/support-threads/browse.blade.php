@extends('voyager::bread.browse')
@section('content')
@php
    foreach ($actions as $i => $action) {
        if ($action instanceof \TCG\Voyager\Actions\ViewAction) {
            $actions[$i]->title = 'Перейти в чат';
        }
    }
@endphp
@parent
@endsection