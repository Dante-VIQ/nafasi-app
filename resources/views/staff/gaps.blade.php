@extends('staff.layout')
@section('title', 'Gaps')
@section('content')
<h1>Where nobody could help</h1>
<p class="note">Searches with no match. Counts below {{ config('nafasi.min_reportable_count') }} are withheld.</p>
<div class="table"><table><tr><th>Need</th><th>Area</th><th>Searches</th></tr>
@forelse ($gaps as $g)
<tr><td>{{ $needs[$g->need]['label'] ?? $g->need }}</td><td>{{ $areas[$g->area_id]->name ?? 'Unknown area' }}</td><td>{{ $g->total }}</td></tr>
@empty<tr><td colspan="3">Nothing to report yet.</td></tr>@endforelse
</table></div>
@endsection
