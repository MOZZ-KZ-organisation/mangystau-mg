@extends('voyager::bread.browse')
@section('content')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.btn[data-original-title="Просмотреть"]').forEach(function(btn){
            btn.innerHTML = 'Перейти в чат';
        });
        document.querySelectorAll('.btn.btn-sm.btn-primary.pull-right.view[title="Просмотреть"], .btn.btn-sm.btn-primary.pull-right.view[title="View"]').forEach(function(btn){
            btn.innerHTML = 'Перейти в чат';
        });
    });
</script>
@parent
@endsection