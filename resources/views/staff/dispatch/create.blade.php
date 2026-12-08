@extends('staff.layout')
@section('title', 'New incident')
@section('content')
<h1>New incident</h1>
<form method="post" action="{{ route('dispatch.store') }}">
    @csrf
    <label for="need">What is needed</label>
    <select id="need" name="need" required>
        @foreach (collect($needs)->groupBy('service', true) as $service => $group)
            <optgroup label="{{ ucfirst($service) }}">
            @foreach ($group as $key => $n)<option value="{{ $key }}" @selected(old('need') === $key)>{{ $n['label'] }}</option>@endforeach
            </optgroup>
        @endforeach
    </select>
    <label for="priority">How urgent</label>
    <select id="priority" name="priority">
        @foreach (['critical' => 'Critical: life at risk now', 'urgent' => 'Urgent', 'routine' => 'Routine'] as $v => $l)<option value="{{ $v }}" @selected(old('priority', 'urgent') === $v)>{{ $l }}</option>@endforeach
    </select>
    <label for="area_id">Area</label>
    <select id="area_id" name="area_id"><option value="">Not sure, I have coordinates</option>
        @foreach ($areas as $a)<option value="{{ $a->id }}" @selected(old('area_id') == $a->id)>{{ $a->county }}: {{ $a->name }}</option>@endforeach
    </select>
    <label for="landmark">Exact place or landmark (where to go, not who)</label>
    <input id="landmark" name="landmark" maxlength="150" value="{{ old('landmark') }}" autocomplete="off">
    <details><summary>Coordinates, if the caller can share them</summary>
        <label for="latitude">Latitude</label><input id="latitude" name="latitude" inputmode="decimal" value="{{ old('latitude') }}">
        <label for="longitude">Longitude</label><input id="longitude" name="longitude" inputmode="decimal" value="{{ old('longitude') }}">
    </details>
    <p class="warn">Do not type names, phone numbers or symptoms. Place details are deleted after {{ config('nafasi.dispatch.location_keep_days') }} days.</p>
    <button class="primary-btn">Find the nearest unit</button>
</form>
@endsection
