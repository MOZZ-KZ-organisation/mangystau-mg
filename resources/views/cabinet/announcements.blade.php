@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@php($lang = app()->getLocale() === 'kk' ? 'kz' : 'ru')
@section('title', $t('announcements'))
@section('content')
    @forelse ($announcements as $a)
        <div class="card">
            <h2>{{ $a["title_$lang"] ?: $a->title_ru }}</h2>
            <p class="muted">{{ $a->created_at->format('d.m.Y H:i') }}</p>
            <div class="text">{{ $a["body_$lang"] ?: $a->body_ru }}</div>
        </div>
    @empty
        <div class="card">{{ $t('announcements_empty') }}</div>
    @endforelse
    <div class="row">
        @if ($announcements->previousPageUrl())<a class="button light" href="{{ $announcements->previousPageUrl() }}">{{ $t('previous') }}</a>@endif
        @if ($announcements->nextPageUrl())<a class="button light" href="{{ $announcements->nextPageUrl() }}">{{ $t('next') }}</a>@endif
    </div>
@endsection
