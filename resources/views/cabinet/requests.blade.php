@extends('cabinet.layout')
@php($t = fn (string $key, array $with = []) => __("cabinet::t.$key", $with))
@section('title', $t('requests'))
@section('content')
    @if ($is_approver)
        <h2>{{ $t('incoming') }}</h2>
        @forelse ($incoming as $r)
            @include('cabinet.request-card', ['r' => $r, 'isIncoming' => true])
        @empty
            <div class="card">{{ $t('incoming_empty') }}</div>
        @endforelse
    @endif
    <form method="POST" action="{{ route('cabinet.requests') }}" class="card" id="new">
        @csrf
        <h2>{{ $t('request_new') }}</h2>
        {{-- Повторное нажатие не создаст вторую заявку --}}
        <input type="hidden" name="client_key" value="{{ Str::uuid() }}">
        <label>{{ $t('request_type') }}
            <select name="type">
                @foreach (array_keys(App\Models\EmployeeRequest::TYPES) as $type)
                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ $t("request_$type") }}</option>
                @endforeach
            </select>
        </label>
        <div data-for="certificate">
            <label>{{ $t('certificate_type') }}
                <select name="certificate_type">
                    @foreach (array_keys(App\Models\EmployeeRequest::CERTIFICATES) as $type)
                        <option value="{{ $type }}" @selected(old('certificate_type') === $type)>{{ $t("certificate_$type") }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="grid" data-for="dates" style="margin-bottom: 0">
            <label>{{ $t('from') }}<input type="date" name="start_date" min="{{ today()->toDateString() }}" value="{{ old('start_date') }}"></label>
            <label>{{ $t('to') }}<input type="date" name="end_date" min="{{ today()->toDateString() }}" value="{{ old('end_date') }}"></label>
        </div>
        <label>{{ $t('comment') }}<textarea name="comment" rows="3" maxlength="1000">{{ old('comment') }}</textarea></label>
        @if ($approver_name)<p class="muted">{{ $t('approver', ['name' => $approver_name]) }}</p>@endif
        <button>{{ $t('send') }}</button>
    </form>
    <h2>{{ $t('mine') }}</h2>
    @forelse ($mine as $r)
        @include('cabinet.request-card', ['r' => $r, 'isIncoming' => false])
    @empty
        <div class="card">{{ $t('mine_empty') }}</div>
    @endforelse
    <script>
        const form = document.getElementById('new');
        const show = () => {
            const isCertificate = form.type.value === 'certificate';
            form.querySelector('[data-for=certificate]').hidden = !isCertificate;
            const dates = form.querySelector('[data-for=dates]');
            dates.style.display = isCertificate ? 'none' : '';
            dates.querySelectorAll('input').forEach(input => input.required = !isCertificate);
        };
        form.type.addEventListener('change', show);
        show();
    </script>
@endsection
