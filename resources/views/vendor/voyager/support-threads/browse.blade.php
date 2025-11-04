@extends('voyager::bread.browse')
@section('content')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('td.bread-actions a.btn.view span').forEach(function(span){
        if (span.innerText.trim() === 'Просмотр') {
            span.innerText = 'Перейти в чат';
        }
    });
});
</script>
@parent
@endsection