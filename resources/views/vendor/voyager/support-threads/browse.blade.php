@extends('voyager::bread.browse')
@section('content')
    @php
        View::composer('voyager::bread.partials.actions', function($view){
            $action = $view->getData()['action'] ?? null;
            if ($action instanceof \TCG\Voyager\Actions\ViewAction) {
                $view->setPath(resource_path('views/vendor/voyager/support-threads/view-action.blade.php'));
            }
        });
    @endphp
    @parent
@endsection