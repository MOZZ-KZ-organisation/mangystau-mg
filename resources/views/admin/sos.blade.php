@extends('voyager::master')

@section('page_title', 'SOS')

@section('page_header')
    <h1 class="page-title"><i class="voyager-warning"></i> Сигналы SOS</h1>
    <p>Страница обновляется каждые 15 секунд. Держите её открытой.</p>
@stop

@section('content')
<div class="page-content container-fluid">
    <div class="panel panel-bordered"><div class="panel-body table-responsive">
        <table class="table">
            <thead><tr><th>Время</th><th>Сотрудник</th><th>Где</th><th>Комментарий</th><th>Статус</th><th>Действия</th></tr></thead>
            <tbody>
                @forelse ($signals as $s)
                    <tr @class(['danger' => $s->status() === 'new', 'warning' => $s->status() === 'accepted'])>
                        <td>
                            {{ $s->created_at->format('d.m.Y H:i:s') }}
                            @if ($s->pressed_at && $s->pressed_at->diffInMinutes($s->created_at, true) >= 1)
                                <br><strong>нажата {{ $s->pressed_at->format('d.m.Y H:i') }}</strong>
                            @endif
                        </td>
                        <td>{{ $s->user?->name }}<br>{{ $s->user?->phone }}<br>{{ $s->user?->subdivision?->name }}</td>
                        <td>
                            @if ($s->latitude !== null)
                                <a target="_blank" rel="noopener" href="https://2gis.kz/geo/{{ $s->longitude }},{{ $s->latitude }}">Открыть на карте</a>
                            @else
                                координаты не переданы
                            @endif
                        </td>
                        <td>{{ $s->comment }}</td>
                        <td>{{ ['new' => 'НОВЫЙ', 'accepted' => 'Принят', 'closed' => 'Закрыт'][$s->status()] }}<br>{{ $s->resolution }}</td>
                        <td>
                            @if ($s->status() === 'new')
                                <form method="POST" action="{{ route('admin.sos.accept', $s) }}">@csrf<button class="btn btn-danger">Принять</button></form>
                            @endif
                            @if ($s->status() !== 'closed')
                                <form method="POST" action="{{ route('admin.sos.close', $s) }}">
                                    @csrf
                                    <input name="resolution" class="form-control" placeholder="Что сделано" required maxlength="500">
                                    <button class="btn btn-default">Закрыть</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Сигналов нет</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $signals->links('pagination::bootstrap-4') }}
    </div></div>
</div>
@stop

@section('javascript')
<script>
    // Не обновляем, пока диспетчер что-то вводит
    setInterval(function () {
        var typing = Array.from(document.querySelectorAll('input[name=resolution]')).some(function (i) { return i.value || i === document.activeElement; });
        if (!typing) location.reload();
    }, 15000);
</script>
@stop
