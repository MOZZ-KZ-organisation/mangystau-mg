@php
    $class = get_class($action);
    $action = new $class($dataType, $data);
@endphp
@can ($action->getPolicy(), $data)
    @if ($action->shouldActionDisplayOnRow($data))
        <a href="{{ $action->getRoute($dataType->name) }}"
            title="Перейти в чат"
            {!! $action->convertAttributesToHtml() !!}
            style="background-color:#28a745;border-color:#28a745;color:white;">
                <i class="voyager-chat"></i>
                <span class="hidden-xs hidden-sm">Перейти в чат</span>
        </a>
    @endif
@endcan