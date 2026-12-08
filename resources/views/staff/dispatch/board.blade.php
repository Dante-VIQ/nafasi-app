@extends('staff.layout')
@section('title', 'Dispatch')
@section('content')
<meta http-equiv="refresh" content="20">
<h1>Dispatch</h1>
<p><a class="choice primary center" href="{{ route('dispatch.create') }}">New incident</a></p>
<p class="note">This page refreshes every 20 seconds. Do not type names or symptoms anywhere.</p>

<h2>Open incidents ({{ $incidents->count() }})</h2>
@forelse ($incidents as $i)
    <a class="card linkcard {{ $i->priority === 'critical' ? 'best' : '' }}" href="{{ route('dispatch.show', $i) }}">
        <p class="rank">{{ $i->source === 'public' ? 'PUBLIC REQUEST · ' : '' }}{{ $i->priority }} · {{ $i->ref }} · {{ $i->created_at->diffForHumans() }}</p>
        <h2>{{ $needs[$i->need]['label'] ?? $i->need }}</h2>
        <p>{{ $i->landmark ?: ($i->area?->name ?? 'Location by coordinates') }}</p>
        @if ($i->source === 'public')
            @php $yes = $i->alerts->where('response', 'yes')->first(); @endphp
            <p><strong class="{{ $yes ? '' : 'flag' }}">{{ $yes ? 'A station is responding' : ($i->alerts->isEmpty() ? 'No station could be texted: call now' : 'Waiting for a station to confirm') }}</strong></p>
        @endif
        <p><strong class="{{ $i->units->isEmpty() ? 'flag' : '' }}">{{ $i->units->isEmpty() ? 'No unit sent yet' : $i->units->map(fn ($u) => $u->name.' ('.str_replace('_', ' ', $u->status).')')->implode(', ') }}</strong></p>
    </a>
@empty
    <p>Nothing open.</p>
@endforelse

<h2>Units ({{ $units->where('status', 'free')->count() }} free of {{ $units->where('is_active', true)->count() }})</h2>
<div class="table"><table>
<tr><th>Unit</th><th>Status</th><th>Crew phone</th></tr>
@forelse ($units as $u)
<tr><td>{{ $u->name }}</td><td>{{ str_replace('_', ' ', $u->status) }}</td><td><a href="tel:{{ str_replace(' ', '', $u->phone) }}">{{ $u->phone }}</a></td></tr>
@empty
<tr><td colspan="3">No units yet. An administrator adds them.</td></tr>
@endforelse
</table></div>
@endsection
