@extends('staff.layout')
@section('title', $unit->exists ? $unit->name : 'New unit')
@section('content')
<h1>{{ $unit->exists ? $unit->name : 'New unit' }}</h1>
<form method="post" action="{{ $unit->exists ? route('admin.units.update', $unit) : route('admin.units.store') }}">
    @csrf @if ($unit->exists) @method('put') @endif
    @foreach (['code' => 'Short code (for example nkr-amb-1)', 'name' => 'Name (for example Ambulance 1)', 'phone' => 'Crew phone, answered on every shift'] as $f => $l)
        <label for="{{ $f }}">{{ $l }}</label><input id="{{ $f }}" name="{{ $f }}" value="{{ old($f, $unit->$f) }}" required>
    @endforeach
    <label for="kind">Kind</label>
    <select id="kind" name="kind">@foreach (\App\Nafasi\Models\Unit::KINDS as $k)<option value="{{ $k }}" @selected(old('kind', $unit->kind) === $k)>{{ str_replace('_', ' ', $k) }}</option>@endforeach</select>
    <label for="provider_id">Base (where it is parked)</label>
    <select id="provider_id" name="provider_id"><option value="">None</option>@foreach ($providers as $p)<option value="{{ $p->id }}" @selected(old('provider_id', $unit->provider_id) == $p->id)>{{ $p->name }}</option>@endforeach</select>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('code') !== null ? old('is_active') : $unit->is_active)>Active</label>
    <button class="primary-btn">Save</button>
</form>
@if ($unit->exists)
<form method="post" action="{{ route('admin.units.destroy', $unit) }}">@csrf @method('delete')<button class="link">Remove this unit</button></form>
@endif
@endsection
