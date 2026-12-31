@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@section('title', $t('title'))
@section('guest', '1')
@section('width', 'narrow')
@section('content')
    <form method="POST" class="card">
        @csrf
        <p>{{ $t('login_text') }}</p>
        <label>{{ $t('identifier') }}<input name="identifier" value="{{ old('identifier') }}" maxlength="20" autocomplete="username" required autofocus></label>
        <label class="check"><input type="checkbox" name="consent" value="1" required> <span>{{ $t('consent') }}</span></label>
        <button>{{ $t('get_code') }}</button>
    </form>
@endsection
