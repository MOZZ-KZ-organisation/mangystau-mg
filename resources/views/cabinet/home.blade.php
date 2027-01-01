@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@php($kk = app()->getLocale() === 'kk')
@php($levels = ['ok' => 'good', 'soon' => 'warn', 'overdue' => 'bad'])
@section('title', $user->name)
@section('content')
    @if ($incoming || $briefings)
        <div class="note warn">
            <b>{{ $t('attention') }}</b>
            @if ($incoming)<div><a href="{{ route('cabinet.requests') }}">{{ $t('attention_requests', ['count' => $incoming]) }}</a></div>@endif
            @if ($briefings)<div><a href="{{ route('cabinet.briefings') }}">{{ $t('attention_briefings', ['count' => $briefings]) }}</a></div>@endif
        </div>
    @endif
    <div class="grid">
        <div class="card">
            <p><span class="muted">{{ $t('employee_number') }}</span><br>{{ $user->employee_number }}</p>
            <p><span class="muted">{{ $t('subdivision') }}</span><br>{{ ($kk ? $user->subdivision?->name_kz : null) ?: $user->subdivision?->name_ru ?? '—' }}</p>
            <p><span class="muted">{{ $t('phone') }}</span><br>{{ $user->phone ?? '—' }}</p>
        </div>
        @if ($hasSchedule)
        <div class="card">
            <h2>{{ $t('next_shift') }}</h2>
            @if ($shift)
                @php($day = $shift->describe())
                <p>{{ $shift->date->format('d.m.Y') }}@if ($day['starts_at']), {{ $day['starts_at'] }}–{{ $day['ends_at'] }}@endif</p>
                <p>{{ $t("type_$shift->type") }}</p>
                @if ($shift->is_demo)<p class="muted">{{ $t('demo') }}</p>@endif
            @else
                <p>{{ $t('no_shift') }}</p>
            @endif
            <a href="{{ route('cabinet.schedule') }}">{{ $t('schedule') }}</a>
        </div>
        @endif
        <div class="card">
            <h2>{{ $t('exam') }}</h2>
            @if ($exam)
                <p>{{ $t('exam_due', ['date' => $exam->due_at->format('d.m.Y')]) }}</p>
                <span class="tag {{ $levels[$exam->status()] }}">{{ $t('exam_' . $exam->status()) }}</span>
            @else
                <p>{{ $t('exam_empty') }}</p>
            @endif
        </div>
    </div>
    <div class="card scroll">
        <h2>{{ $t('ppe') }}</h2>
        @if ($ppe->isEmpty())
            <p>{{ $t('ppe_empty') }}</p>
        @else
            <table>
                <tr><th>{{ $t('ppe_name') }}</th><th>{{ $t('ppe_size') }}</th><th>{{ $t('ppe_quantity') }}</th><th>{{ $t('ppe_issued') }}</th><th>{{ $t('ppe_replace') }}</th><th></th></tr>
                @foreach ($ppe as $item)
                    <tr>
                        <td>{{ $kk ? $item->type->name_kz : $item->type->name_ru }}</td>
                        <td>{{ $item->size ?? '—' }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $item->issued_at->format('d.m.Y') }}</td>
                        <td>{{ $item->replace_at?->format('d.m.Y') ?? $t('ppe_worn') }}</td>
                        <td><span class="tag {{ $levels[$item->status()] }}">{{ $t('ppe_' . $item->status()) }}</span></td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
