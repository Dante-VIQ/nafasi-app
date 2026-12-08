@extends('public.layout')
@section('content')
@if ($incident->isActive())<meta http-equiv="refresh" content="15">@endif
<h1>{{ $incident->status === 'cancelled' ? __('ui.help_closed') : __('ui.help_sent') }}</h1>
<p>{{ app()->getLocale() === 'sw' ? $need['sw'] : $need['label'] }} · {{ $incident->ref }}</p>

@if ($incident->status === 'cancelled')
    <p class="warn">{{ __('ui.help_cancelled') }}</p>
@elseif ($stations->isEmpty())
    <p class="warn">{{ __('ui.help_none_alerted') }}</p>
@elseif ($stations->contains('state', 'yes'))
    <p class="warn"><strong>{{ __('ui.help_coming') }}</strong></p>
@else
    <p class="warn">{{ __('ui.help_waiting') }}</p>
@endif

@foreach ($stations as $s)
    <article class="card {{ $s['state'] === 'yes' ? 'best' : '' }}">
        <h2>{{ $s['provider']->name }}</h2>
        <p><span class="status {{ $s['state'] === 'yes' ? 'available' : ($s['state'] === 'no' ? 'cannot_receive' : 'busy') }}">{{ __('ui.help_state.'.$s['state']) }}</span></p>
        <a class="callbtn" href="tel:{{ str_replace(' ', '', $s['provider']->phone) }}">{{ __('ui.call') }} {{ $s['provider']->phone }}</a>
    </article>
@endforeach

<h2>{{ __('ui.help_call_too') }}</h2>
@include('public.lines', ['lines' => collect($lines)->map(fn ($l) => ['when' => 'always'] + $l)->all()])
<p class="note">{{ __('ui.help_keep', ['hours' => config('nafasi.alerts.callback_keep_hours')]) }}</p>
@endsection
