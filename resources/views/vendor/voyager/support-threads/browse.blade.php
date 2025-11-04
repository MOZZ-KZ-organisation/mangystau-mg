@extends('voyager::bread.browse')
@section('content')
@php
    $modifiedActions = $actions->map(function($action){
        if ($action instanceof \TCG\Voyager\Actions\ViewAction) {
            $action->title = 'Перейти в чат';
        }
        return $action;
    });
    $actions = $modifiedActions;
@endphp
@parent
@endsection