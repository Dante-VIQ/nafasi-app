@extends('public.layout')
@section('title', $unit->name.' · Nafasi')
@section('content')
<h1>{{ $unit->name }}</h1>
<p><strong>{{ $unit->status === 'free' ? 'You are free' : str_replace('_', ' ', $unit->status) }}</strong></p>
@if ($problem)<p class="warn" role="alert">{{ $problem }}</p>@endif
@if ($incident)
    @php $place = $incident->location(); @endphp
    <div class="card best">
        <p class="rank">{{ $incident->ref }}</p>
        <h2>{{ $incident->landmark ?: ($incident->area?->name ?? 'See the map') }}</h2>
        @if ($place)<p><a href="https://maps.google.com/?q={{ round($place->latitude, 5) }},{{ round($place->longitude, 5) }}" rel="noreferrer">Open map</a></p>@endif
        @if ($incident->destination)<p>Take the patient to <strong>{{ $incident->destination->name }}</strong></p>@endif
    </div>
    @if ($button)
        <form method="post" action="{{ route('crew.step', $unit->crew_token) }}"><button class="callbtn">{{ $button[1] }}</button></form>
    @endif
    <form method="post" action="{{ route('crew.free', $unit->crew_token) }}"><button class="callbtn">{{ $unit->status === 'at_hospital' || $unit->status === 'on_scene' ? 'I am free' : 'Stand me down: I am free' }}</button></form>
@else
    <p>Nothing assigned. The dispatcher will text you when there is a call.</p>
@endif
<p class="note">Do not type patient names or conditions anywhere. Call the dispatcher if something is wrong.</p>
@endsection
