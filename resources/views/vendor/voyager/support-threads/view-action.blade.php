@php
    $id = $dataTypeContent->id;
    $url = $action->getRoute($id);
@endphp
<a href="{{ $url }}"
   title="Перейти в чат"
   class="btn btn-sm btn-warning pull-right view">
    <i class="voyager-chat"></i>
    <span class="hidden-xs hidden-sm">Перейти в чат</span>
</a>