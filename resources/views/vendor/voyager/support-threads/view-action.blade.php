@if($data)
    @php
        // recreate object with row data same as core voyager
        $class = get_class($action);
        $action = new $class($dataType, $data);
    @endphp

    @can ($action->getPolicy(), $data)
        @if ($action->shouldActionDisplayOnRow($data))
            <a href="{{ $action->getRoute($dataType->name) }}" title="Перейти в чат" {!! $action->convertAttributesToHtml() !!}>
                <i class="voyager-chat"></i> <span class="hidden-xs hidden-sm">Перейти в чат</span>
            </a>
        @endif
    @endcan
@elseif (method_exists($action, 'massAction'))
    <form method="post" action="{{ route('voyager.'.$dataType->slug.'.action') }}" style="display:inline">
        {{ csrf_field() }}
        <button type="submit" {!! $action->convertAttributesToHtml() !!}>
            <i class="voyager-chat"></i> Перейти в чат
        </button>
        <input type="hidden" name="action" value="{{ get_class($action) }}">
        <input type="hidden" name="ids" value="" class="selected_ids">
    </form>
@endif