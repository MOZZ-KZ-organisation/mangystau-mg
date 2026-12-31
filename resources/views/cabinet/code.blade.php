@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@section('title', $t('code'))
@section('guest', '1')
@section('width', 'narrow')
@section('content')
    <form method="POST" class="card">
        @csrf
        <p>{{ $t('code_text') }}</p>
        <label>{{ $t('code') }}<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus></label>
        <button>{{ $t('enter') }}</button>
    </form>
    <a href="{{ route('cabinet.login') }}">{{ $t('other_number') }}</a>
@endsection
