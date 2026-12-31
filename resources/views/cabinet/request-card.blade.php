@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@php($day = fn (string $value) => Carbon\CarbonImmutable::parse($value)->timezone(config('app.timezone'))->format('d.m.Y'))
<div class="card">
    <div class="row">
        <b>{{ $t("request_{$r['type']}") }}@if ($r['certificate_type']): {{ $t("certificate_{$r['certificate_type']}") }}@endif</b>
        <span class="tag {{ ['approved' => 'good', 'rejected' => 'bad', 'pending' => 'warn'][$r['status']] ?? '' }}">{{ $t("status_{$r['status']}") }}</span>
    </div>
    @if ($isIncoming)<p>{{ $r['employee']['name'] }} ({{ $r['employee']['employee_number'] }})</p>@endif
    @if ($r['start_date'])<p>{{ $day($r['start_date']) }} – {{ $day($r['end_date']) }}</p>@endif
    @if ($r['comment'])<p class="text">{{ $r['comment'] }}</p>@endif
    @if ($r['decided_by'])<p class="muted">{{ $t('decided_by', ['name' => $r['decided_by']]) }}, {{ $day($r['decided_at']) }}</p>@endif
    @if ($r['decision_comment'])<p class="text">{{ $r['decision_comment'] }}</p>@endif
    @if ($r['status'] === 'pending' && $isIncoming)
        <form method="POST" action="{{ route('cabinet.requests.decision', $r['id']) }}">
            @csrf
            <label>{{ $t('reason') }}<input name="comment" maxlength="1000"></label>
            <button name="status" value="approved">{{ $t('approve') }}</button>
            <button name="status" value="rejected" class="light">{{ $t('reject') }}</button>
        </form>
    @elseif ($r['status'] === 'pending')
        <form method="POST" action="{{ route('cabinet.requests.cancel', $r['id']) }}" onsubmit="return confirm(this.dataset.question)" data-question="{{ $t('cancel_question') }}">
            @csrf
            <button class="light">{{ $t('cancel') }}</button>
        </form>
    @endif
</div>
