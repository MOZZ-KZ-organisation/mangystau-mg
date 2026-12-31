@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@php($day = fn (string $value) => Carbon\CarbonImmutable::parse($value)->timezone(config('app.timezone'))->format('d.m.Y'))
@section('title', $t('briefings'))
@section('content')
    @forelse ($briefings as $b)
        <div class="card">
            <div class="row"><h2>{{ $b['title'] }}</h2><span class="tag {{ ['done' => 'good', 'expired' => 'bad', 'pending' => 'warn'][$b['status']] }}">{{ $t("briefing_{$b['status']}") }}</span></div>
            <div class="text">{{ $b['content'] }}</div>
            @if ($b['status'] !== 'done')
                <form method="POST" action="{{ route('cabinet.briefings.complete', $b['id']) }}">@csrf<button>{{ $t('acknowledge') }}</button></form>
            @elseif ($b['expires_at'])
                <p class="muted">{{ $t('briefing_until', ['date' => $day($b['expires_at'])]) }}</p>
            @endif
        </div>
    @empty
        <div class="card">{{ $t('briefings_empty') }}</div>
    @endforelse
@endsection
