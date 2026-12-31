@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@php($number = fn ($value) => ! $value ? '' : rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ','))
@section('title', $t('schedule'))
@section('content')
    <div class="row card">
        <a class="button light" href="{{ route('cabinet.schedule', ['month' => $month->subMonth()->format('Y-m')]) }}">{{ $t('previous') }}</a>
        <b>{{ $month->format('m.Y') }}</b>
        <a class="button light" href="{{ route('cabinet.schedule', ['month' => $month->addMonth()->format('Y-m')]) }}">{{ $t('next') }}</a>
    </div>
    @if ($is_demo)<div class="note warn">{{ $t('demo') }}</div>@endif
    <div class="card scroll">
        @if (! $days)
            <p>{{ $t('schedule_empty') }}</p>
        @else
            <p>{{ $t('shifts_total', ['plan' => $totals['planned_shifts'], 'fact' => $totals['worked_shifts']]) }}</p>
            <table>
                <tr><th>{{ $t('date') }}</th><th>{{ $t('day') }}</th><th>{{ $t('time') }}</th><th>{{ $t('plan') }}</th><th>{{ $t('fact') }}</th><th>{{ $t('overtime') }}</th></tr>
                @foreach ($days as $d)
                    @php($date = Carbon\CarbonImmutable::parse($d['date'])->locale(app()->getLocale()))
                    <tr @if ($date->isToday()) class="today" @endif>
                        <td class="nowrap">{{ $date->format('d.m') }}, {{ $date->minDayName }}</td>
                        <td>{{ $t("type_{$d['type']}") }}</td>
                        <td class="nowrap">{{ $d['starts_at'] ? "{$d['starts_at']}–{$d['ends_at']}" : '' }}</td>
                        <td>{{ $number($d['planned_hours']) }}</td>
                        <td>{{ $number($d['worked_hours']) }}</td>
                        <td>{{ $number($d['overtime_hours']) }}</td>
                    </tr>
                @endforeach
                <tr><td colspan="3"><b>{{ $t('total') }}</b></td><td><b>{{ $number($totals['planned_hours']) }}</b></td><td><b>{{ $number($totals['worked_hours']) }}</b></td><td><b>{{ $number($totals['overtime_hours']) }}</b></td></tr>
            </table>
        @endif
    </div>
@endsection
