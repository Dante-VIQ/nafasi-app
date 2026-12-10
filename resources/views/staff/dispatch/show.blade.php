@extends('staff.layout')
@section('title', 'Incident '.$incident->ref)
@section('content')
@if ($incident->isActive())<meta http-equiv="refresh" content="20">@endif
@php
    $labels = ['created' => 'Incident opened', 'assigned' => 'Unit assigned', 'en_route' => 'En route', 'on_scene' => 'On scene', 'transporting' => 'Transporting',
        'at_hospital' => 'At hospital', 'alerted' => 'Station texted', 'prealert' => 'Hospital pre-alerted', 'prealert_eta' => 'Hospital told ETA', 'responding' => 'Station says it is responding', 'declined' => 'Station cannot come', 'false_alarm' => 'Station says false alarm', 'unanswered' => 'No station has confirmed', 'released' => 'Unit released', 'destination' => 'Destination set', 'closed' => 'Closed', 'cancelled' => 'Cancelled'];
    $tz = config('nafasi.timezone');
@endphp
<p><a href="{{ route('dispatch.board') }}">← All incidents</a></p>
<h1>{{ $needs[$incident->need]['label'] ?? $incident->need }}</h1>
<p><strong>{{ strtoupper($incident->priority) }}</strong> · {{ $incident->ref }} · {{ $incident->status }} · opened {{ $incident->created_at->diffForHumans() }}</p>
<p>{{ $incident->landmark ?: 'No landmark' }} · {{ $incident->area?->name ?? 'by coordinates' }}
    @if ($incident->latitude !== null)· <a href="https://www.google.com/maps/dir/?api=1&destination={{ $incident->latitude }},{{ $incident->longitude }}" rel="noopener noreferrer" target="_blank">Map</a>@endif</p>
@if ($incident->source === 'public')
    <div class="card best">
        <p class="rank">Public request for help</p>
        @if ($incident->callback_phone)
            <a class="callbtn" href="tel:{{ $incident->callback_phone }}">Call the caller back {{ $incident->callback_phone }}</a>
            <p class="note">The number is deleted {{ config('nafasi.alerts.callback_keep_hours') }} hours after the request.</p>
        @else
            <p class="note">The caller's number has been deleted.</p>
        @endif
        @foreach ($incident->alerts->groupBy('provider_id') as $rows)
            <p>{{ $rows->first()->provider->name }}:
                <strong>{{ $rows->pluck('response')->contains('yes') ? 'responding' : ($rows->pluck('response')->contains('false') ? 'says false alarm' : ($rows->pluck('response')->contains('no') ? 'cannot come' : ($rows->contains('sent', true) ? 'texted, no reply yet' : 'text failed: call them'))) }}</strong>
                · <a href="tel:{{ str_replace(' ', '', $rows->first()->provider->phone) }}">{{ $rows->first()->provider->phone }}</a></p>
        @endforeach
        @if ($incident->alerts->isEmpty())<p class="warn">No station could be texted. Call the nearest ones now.</p>@endif
    </div>
@endif
@if ($errors->has('dispatch'))<p class="warn" role="alert">{{ $errors->first('dispatch') }}</p>@endif

<h2>Units on this incident</h2>
@forelse ($incident->units as $u)
    <div class="card">
        <h2>{{ $u->name }} · {{ str_replace('_', ' ', $u->status) }}</h2>
        <a class="callbtn" href="tel:{{ str_replace(' ', '', $u->phone) }}">Call crew {{ $u->phone }}</a>
        <div class="actions">
            @foreach ($next[$u->status] ?? [] as $to)
                @continue($to === 'transporting' && $u->kind !== 'ambulance')
                <form method="post" action="{{ route('dispatch.advance', $u) }}">@csrf<input type="hidden" name="to" value="{{ $to }}"><button>Now {{ str_replace('_', ' ', $to) }}</button></form>
            @endforeach
            <form method="post" action="{{ route('dispatch.release', $u) }}">@csrf<button>Free again</button></form>
        </div>
    </div>
@empty
    <p class="warn">No unit sent yet.</p>
@endforelse

@if ($incident->isActive())
    <h2>Nearest units</h2>
    <p class="note">Distance is in a straight line from the unit's base. Minutes are a rough estimate: confirm with the crew.</p>
    @forelse ($candidates as $c)
        @continue($incident->units->contains('id', $c['unit']->id))
        <div class="card {{ $c['free'] ? '' : 'muted' }}">
            <h2>{{ $c['unit']->name }}</h2>
            <p>{{ $c['km'] !== null ? $c['km'].' km, about '.$c['minutes'].' min (from '.$c['from'].')' : 'No position known' }} · <strong>{{ str_replace('_', ' ', $c['unit']->status) }}</strong></p>
            @if ($c['free'])
                <form method="post" action="{{ route('dispatch.assign', [$incident, $c['unit']]) }}">@csrf<button class="primary-btn">Send {{ $c['unit']->name }}</button></form>
            @else
                <p class="note">Not free. If the crew says it is, mark it free on the Units page first.</p>
            @endif
        </div>
    @empty
        <p class="warn">No unit of this kind is on the system. Use the phone.</p>
    @endforelse

    @if ($destinations)
        <h2>Take the patient to</h2>
        @foreach ($destinations as $d)
            <div class="card {{ $incident->destination_provider_id === $d['id'] ? 'best' : '' }}">
                <h2>{{ $d['name'] }}</h2>
                <p><span class="status {{ $d['status'] }}">{{ __('ui.status.'.$d['status']) }}</span> · {{ $d['distance_km'] }} km · {{ collect($d['can'])->map(fn ($c) => __("ui.can.$c"))->implode(' · ') }}</p>
                <div class="actions">
                    <a href="tel:{{ str_replace(' ', '', $d['phone']) }}">Call {{ $d['phone'] }}</a>
                    @if ($incident->destination_provider_id !== $d['id'])
                    <form method="post" action="{{ route('dispatch.destination', $incident) }}">@csrf<input type="hidden" name="provider_id" value="{{ $d['id'] }}"><button>Take here</button></form>
                    @else<span>Chosen. Call them so they expect the patient.</span>@endif
                </div>
            </div>
        @endforeach
    @endif

    <h2>Finish</h2>
    <div class="actions">
        <form method="post" action="{{ route('dispatch.finish', $incident) }}">@csrf<button>Close incident</button></form>
        <form method="post" action="{{ route('dispatch.finish', $incident) }}">@csrf<input type="hidden" name="cancel" value="1"><button>Cancel (false alarm or duplicate)</button></form>
    </div>
@elseif ($incident->destination)
    <p>Taken to {{ $incident->destination->name }}.</p>
@endif

<h2>Timeline</h2>
<div class="table"><table>
@foreach ($incident->events as $e)
<tr><td>{{ $e->at->timezone($tz)->format('H:i:s') }}</td><td>+{{ $e->at->diffInSeconds($incident->created_at, true) < 3600 ? gmdate('i:s', (int) $e->at->diffInSeconds($incident->created_at, true)) : '1h+' }}</td><td>{{ $labels[$e->event] ?? $e->event }}{{ $e->unit ? ': '.$e->unit->name : '' }}{{ $e->provider ? ': '.$e->provider->name : '' }}</td></tr>
@endforeach
</table></div>
@endsection
