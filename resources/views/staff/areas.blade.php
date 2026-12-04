@extends('staff.layout')
@section('title', 'Areas')
@section('content')
<h1>Areas</h1>
<div class="table"><table><tr><th>County</th><th>Area</th><th>Centre point</th></tr>
@forelse ($areas as $a)<tr><td>{{ $a->county }}</td><td>{{ $a->name }}</td><td>{{ $a->latitude }}, {{ $a->longitude }}</td></tr>
@empty<tr><td colspan="3">No areas yet.</td></tr>@endforelse
</table></div>
<h2>Add or move an area</h2>
<form method="post" action="{{ route('admin.areas.store') }}">
    @csrf
    @foreach (['county' => 'County', 'name' => 'Area name', 'latitude' => 'Latitude', 'longitude' => 'Longitude'] as $f => $l)
        <label for="{{ $f }}">{{ $l }}</label><input id="{{ $f }}" name="{{ $f }}" value="{{ old($f) }}" required>
    @endforeach
    <button class="primary-btn">Save area</button>
</form>
@endsection
