@extends('voyager::bread.browse')

@section('content')
    @php
        // переименовываем action кнопки
        add_filter('voyager.browse.action.button.text', function($defaultText, $action, $dataType, $data) {
            // переименовываем только кнопку просмотра
            if ($action instanceof \TCG\Voyager\Actions\ViewAction) {
                return 'Перейти в чат';
            }
            return $defaultText;
        }, 10, 4);
    @endphp

    @parent
@endsection