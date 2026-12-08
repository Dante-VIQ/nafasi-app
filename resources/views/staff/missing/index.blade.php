@extends('staff.layout')
@section('title', 'Missing child alerts')
@section('content')
<h1>Missing child alerts</h1>
<p><a class="choice primary center" href="{{ route('missing.create') }}">Issue an alert</a></p>
<p class="note">You see only the alerts you issued. Do not enter anything you are not authorised to publish.</p>
@forelse ($cases as $c)
    <a class="card linkcard {{ $c->isActive() ? 'best' : '' }}" href="{{ $c->isActive() ? route('missing.show', $c) : '#' }}">
        <p class="rank">{{ $c->ref }} · {{ $c->status }} · issued {{ $c->created_at->diffForHumans() }}</p>
        @if ($c->isActive())
            <h2>{{ $c->child_name }}</h2>
            <p>Lapses {{ $c->expires_at->diffForHumans() }} · <strong>{{ $c->sightings_count }}</strong> sighting reports</p>
        @else
            <p>Closed. Names, photos and sightings were deleted.</p>
        @endif
    </a>
@empty
    <p>No alerts yet.</p>
@endforelse
@endsection
