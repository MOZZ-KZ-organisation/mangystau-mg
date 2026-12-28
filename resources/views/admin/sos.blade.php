@extends('voyager::master')

@section('page_title', 'SOS')

@section('page_header')
    <h1 class="page-title"><i class="voyager-warning"></i> Сигналы SOS</h1>
    <p>Список обновляется каждые 15 секунд. Держите эту вкладку открытой и на виду.</p>
    <button type="button" class="btn btn-primary" id="sos-sound">Включить звук</button>
    <strong id="sos-sound-hint" class="text-danger">Звук выключен: браузер разрешает его только после нажатия.</strong>
@stop

@section('content')
<div class="page-content container-fluid">
    <div class="alert alert-danger" id="sos-offline" style="display:none">
        Последнее действие не выполнено или список не обновляется: нет связи с сервером или закончился сеанс. Новые сигналы здесь не появятся. Обновите страницу.
    </div>
    <div id="sos-list" data-new="{{ $newCount }}">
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
                                <a class="btn btn-primary" target="_blank" rel="noopener" href="https://2gis.kz/geo/{{ $s->longitude }},{{ $s->latitude }}">Открыть на карте</a>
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
</div>
@stop

@section('javascript')
<script>
(function () {
    var audio = null, title = document.title;

    function newCount() {
        return Number(document.getElementById('sos-list').dataset.new);
    }

    function beep() {
        if (!audio || audio.state !== 'running') return;
        [0, 0.4, 0.8].forEach(function (delay) {
            var tone = audio.createOscillator(), volume = audio.createGain();
            tone.frequency.value = 880;
            volume.gain.value = 0.4;
            tone.connect(volume).connect(audio.destination);
            tone.start(audio.currentTime + delay);
            tone.stop(audio.currentTime + delay + 0.25);
        });
    }

    // Звучит при каждом обновлении, пока сигнал не примут
    function alarm() {
        var count = newCount();
        document.title = count ? '(' + count + ') SOS!' : title;
        if (count) beep();
    }

    // Не заменяем список, пока диспетчер что-то вводит, но о новых сигналах сообщаем
    function isTyping() {
        return Array.from(document.querySelectorAll('input[name=resolution]')).some(function (i) {
            return i.value || i === document.activeElement;
        });
    }

    function load(url, options, isAction) {
        fetch(url, Object.assign({credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(12000)}, options))
            .then(function (response) { return response.ok ? response.text() : Promise.reject(response.status); })
            .then(function (html) {
                var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('sos-list');
                // Вместо списка пришла страница входа
                if (!fresh) return Promise.reject('no list');
                var list = document.getElementById('sos-list');
                if (!isAction && isTyping()) list.dataset.new = fresh.dataset.new;
                else list.replaceWith(document.importNode(fresh, true));
                document.getElementById('sos-offline').style.display = 'none';
            })
            .catch(function () { document.getElementById('sos-offline').style.display = ''; })
            .then(alarm);
    }

    // Без перезагрузки страницы: после неё браузер снова выключил бы звук
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.closest('#sos-list')) return;
        event.preventDefault();
        load(form.action, {method: 'POST', body: new FormData(form)}, true);
    });

    document.getElementById('sos-sound').addEventListener('click', function () {
        audio = audio || new (window.AudioContext || window.webkitAudioContext)();
        audio.resume().then(function () {
            document.getElementById('sos-sound').style.display = 'none';
            document.getElementById('sos-sound-hint').className = '';
            document.getElementById('sos-sound-hint').textContent = 'Звук включён. После перезагрузки страницы включите его снова.';
            beep();
        });
    });

    alarm();
    setInterval(function () { load(location.href); }, 15000);
})();
</script>
@stop
