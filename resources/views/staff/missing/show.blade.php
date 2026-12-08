@extends('staff.layout')
@section('title', 'Alert '.$case->ref)
@section('content')
<meta http-equiv="refresh" content="60">
<h1>{{ $case->child_name }} · {{ $case->ref }}</h1>
<p>Public page: <a href="{{ route('missing.public.show', $case->ref) }}">{{ route('missing.public.show', $case->ref) }}</a></p>
<p class="note">Lapses {{ $case->expires_at->toDayDateTimeString() }}.</p>
<form method="post" action="{{ route('missing.extend', $case) }}">@csrf<button class="choice">Extend 7 days</button></form>
<form method="post" action="{{ route('missing.close', $case) }}">@csrf<input type="hidden" name="outcome" value="found"><button class="choice primary">Found safe: close and delete everything</button></form>
<form method="post" action="{{ route('missing.close', $case) }}">@csrf<input type="hidden" name="outcome" value="closed"><button class="choice">Withdraw alert</button></form>

<h2>Sighting reports ({{ $case->sightings->count() }})</h2>
<p class="note">Anonymous and unverified. Only you can see them. We do not know who sent them.</p>
@forelse ($case->sightings as $s)
    <div class="card">
        <p class="rank">{{ $s->created_at->diffForHumans() }}{{ $s->seen_when ? ' · seen '.$s->seen_when : '' }}</p>
        <p><strong>{{ $s->place }}</strong></p>
        @if ($s->note)<p>{{ $s->note }}</p>@endif
        <form method="post" action="{{ route('missing.sightings.destroy', [$case, $s]) }}">@csrf @method('DELETE')<button class="choice">Delete</button></form>
    </div>
@empty
    <p>None yet.</p>
@endforelse
@endsection
