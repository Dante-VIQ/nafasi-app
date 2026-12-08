@extends('staff.layout')
@section('title', 'Response times')
@section('content')
<h1>Response times</h1>
<p class="note">Middle value (median) over the last 30 days, from the times recorded on each incident.</p>
@php $fmt = fn ($s) => $s === null ? 'no data yet' : ($s < 60 ? round($s).' s' : floor($s / 60).' min '.round($s % 60).' s'); @endphp
<div class="table"><table>
<tr><td>Incidents</td><td><strong>{{ $t['incidents'] }}</strong></td></tr>
<tr><td>Opened to a unit assigned</td><td><strong>{{ $fmt($t['call_to_dispatch']) }}</strong></td></tr>
<tr><td>Assigned to on scene</td><td><strong>{{ $fmt($t['dispatch_to_scene']) }}</strong></td></tr>
<tr><td>On scene to at hospital</td><td><strong>{{ $fmt($t['scene_to_hospital']) }}</strong></td></tr>
</table></div>
<p class="note">"Opened" is when the desk entered the incident, not when the caller dialled, so it understates the real wait. Ask callers or the hospital log for the true start.</p>
@endsection
