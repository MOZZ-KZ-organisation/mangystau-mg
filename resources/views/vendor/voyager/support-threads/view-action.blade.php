@php
    if ($dataTypeContent instanceof \Illuminate\Support\Collection) {
        return;
    }
    $id = $dataTypeContent->getKey();
    $url = route($dataType->slug.'.show', $id);
@endphp
<a href="{{ $url }}"
   title="Перейти в чат"
   class="btn btn-sm btn-warning pull-right view">
    <i class="voyager-chat"></i>
    <span class="hidden-xs hidden-sm">Перейти в чат</span>
</a>