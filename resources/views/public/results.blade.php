@extends('public.layout')
@section('content')
<h1>{{ app()->getLocale() === 'sw' ? $need['sw'] : $need['label'] }}</h1>
@include('public.lines')

@if ($failed)
    <p class="warn">{{ __('ui.failed') }}</p>
@elseif (! $matches)
    <p class="warn">{{ __('ui.nothing') }}</p>
@elseif ($widened)
    <p class="warn">{{ __('ui.widened') }}</p>
@endif

@foreach ($matches as $m)
    @php
        $share = $m['name'].' '.$m['phone'].($m['landmark'] ? ' ('.$m['landmark'].')' : '');
        $map = 'https://www.google.com/maps/dir/?api=1&destination='.$m['latitude'].','.$m['longitude'];
    @endphp
    <article class="card {{ $loop->first ? 'best' : '' }}">
        <p class="rank">{{ $loop->first ? __('ui.best') : __('ui.backup') }}</p>
        <h2>{{ $m['name'] }}</h2>
        <p><span class="status {{ $m['status'] }}">{{ __('ui.status.'.$m['status']) }}</span>
            @if ($m['status_reported_at']) {{ \Carbon\Carbon::parse($m['status_reported_at'])->locale(app()->getLocale())->diffForHumans() }} @endif</p>
        @if ($m['instead_of'])<p>{{ __('ui.instead_of', ['name' => $m['instead_of']]) }}</p>@endif
        @if ($m['covers_area'])<p>{{ __('ui.covers') }}</p>@endif
        <p>{{ __('ui.km', ['km' => $m['distance_km']]) }}@if ($m['landmark']) · {{ $m['landmark'] }}@endif</p>
        <p class="note">{{ collect($m['can'])->map(fn ($c) => __("ui.can.$c"))->implode(' · ') }}@if ($m['payment']) · {{ strtoupper(implode(', ', $m['payment'])) }}@endif</p>
        <a class="callbtn" href="tel:{{ str_replace(' ', '', $m['phone']) }}">{{ __('ui.call') }} {{ $m['phone'] }}</a>
        <div class="actions">
            <a href="{{ $map }}" rel="noopener noreferrer" target="_blank">{{ __('ui.directions') }}</a>
            <a href="https://wa.me/?text={{ rawurlencode($share.' '.$map) }}" rel="noopener noreferrer" target="_blank">WhatsApp</a>
            <a href="sms:?body={{ rawurlencode($share) }}">SMS</a>
        </div>
        <details class="fb">
            <summary>{{ __('ui.helped_q') }}</summary>
            <form method="post" action="{{ page('feedback') }}">
                <input type="hidden" name="provider" value="{{ $m['id'] }}">
                <button name="outcome" value="helped">{{ __('ui.helped') }}</button>
                <button name="outcome" value="not_helped">{{ __('ui.not_helped') }}</button>
                <button name="outcome" value="turned_away">{{ __('ui.turned_away') }}</button>
            </form>
        </details>
        <p class="note">{{ __('ui.verified_on', ['date' => $m['verified_on']]) }}</p>
    </article>
@endforeach
@if ($matches)<p class="note">{{ __('ui.confirm') }}</p>@endif
@if (! $failed && ($origin ?? false) && \App\Nafasi\Alerts::enabled() && in_array($key, config('nafasi.dispatch.needs'), true))
    <form method="post" action="{{ page('help.start') }}">
        @foreach ($origin as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <button class="choice primary">{{ __('ui.help_button') }}</button>
    </form>
@endif
@endsection
