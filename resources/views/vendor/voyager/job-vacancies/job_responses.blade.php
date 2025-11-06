@php
    use Illuminate\Support\Str;
    $route = request()->route()?->getName();
    $isBrowse = Str::contains($route, 'voyager.job-vacancies.index');
    $isRead = Str::contains($route, ['voyager.job-vacancies.show', 'voyager.job-vacancies.read']);
    $data = $data ?? $dataTypeContent ?? null;
@endphp
@if($data && $data->jobResponses->count())
    @if($isBrowse)
        {{-- в browse только кол-во и клик --}}
        <a href="{{ route('voyager.job-vacancies.show', $data->id) }}"
           style="text-decoration:none; color:#208590;">
            <p style="margin:0;">Откликов: {{ $data->jobResponses->count() }}</p>
        </a>
    @elseif($isRead)
        {{-- в read выводим списком --}}
        <div style="display:flex; flex-direction:column; gap:4px;">
            @foreach($data->jobResponses as $resp)
                <a href="{{ route('voyager.job-responses.show', $resp->id) }}"
                   style="text-decoration:none; color:#208590;">
                    <p style="margin:0;">
                        {{ $resp->user?->name ?? 'Без имени' }}:
                        {{ Str::limit($resp->message, 50) }}
                    </p>
                </a>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет откликов</span>
@endif
