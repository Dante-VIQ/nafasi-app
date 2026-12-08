@extends('staff.layout')
@section('title', $provider->exists ? $provider->name : 'New provider')
@section('content')
<h1>{{ $provider->exists ? $provider->name : 'New provider' }}</h1>
@if ($provider->exists)
    <p>{{ $provider->verified_on ? 'Verified on '.$provider->verified_on->toDateString() : 'Not verified: hidden from the public.' }}</p>
    <div class="actions">
        <form method="post" action="{{ route('admin.providers.verify', $provider) }}">@csrf<button>I checked these details today</button></form>
        @if ($provider->verified_on)<form method="post" action="{{ route('admin.providers.unverify', $provider) }}">@csrf @method('delete')<button>Remove verification</button></form>@endif
    </div>
@endif

<form method="post" action="{{ $provider->exists ? route('admin.providers.update', $provider) : route('admin.providers.store') }}">
    @csrf @if ($provider->exists) @method('put') @endif
    @php $sent = old('code') !== null; @endphp
    @foreach (['code' => 'Short code', 'name' => 'Name', 'county' => 'County', 'phone' => 'Phone', 'landmark' => 'Landmark', 'latitude' => 'Latitude', 'longitude' => 'Longitude'] as $field => $label)
        <label for="{{ $field }}">{{ $label }}</label>
        <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $provider->$field) }}" @required($field !== 'landmark')>
    @endforeach
    <label for="type">Type</label>
    <select id="type" name="type">@foreach (\App\Nafasi\ProviderRules::TYPES as $type)<option value="{{ $type }}" @selected(old('type', $provider->type) === $type)>{{ str_replace('_', ' ', $type) }}</option>@endforeach</select>

    <h2>What they can do</h2>
    @foreach (config('nafasi.capabilities') as $c)
        <label class="check"><input type="checkbox" name="capabilities[]" value="{{ $c }}" @checked(in_array($c, $sent ? old('capabilities', []) : ($provider->capabilities ?? [])))>{{ __("ui.can.$c") }}</label>
    @endforeach

    <details><summary>Requests they do not take</summary>
    @foreach (config('nafasi.needs') as $key => $need)
        <label class="check"><input type="checkbox" name="does_not_handle[]" value="{{ $key }}" @checked(in_array($key, $sent ? old('does_not_handle', []) : ($provider->does_not_handle ?? [])))>{{ $need['label'] }}</label>
    @endforeach
    </details>

    <h2>Hours and payment</h2>
    <label class="check"><input type="checkbox" name="open_24h" value="1" @checked($sent ? old('open_24h') : $provider->open_24h)>Open all day and night</label>
    <label for="opens_at">Opens</label><input id="opens_at" type="time" name="opens_at" value="{{ old('opens_at', $provider->opens_at) }}">
    <label for="closes_at">Closes</label><input id="closes_at" type="time" name="closes_at" value="{{ old('closes_at', $provider->closes_at) }}">
    <label for="payment">Payment accepted (for example: sha, cash)</label><input id="payment" name="payment" value="{{ old('payment', implode(', ', $provider->payment ?? [])) }}">

    <details><summary>Areas they are responsible for</summary>
    @foreach ($areas as $area)
        <label class="check"><input type="checkbox" name="covers[]" value="{{ $area->id }}" @checked(in_array($area->id, $sent ? old('covers', []) : $covered))>{{ $area->county }}: {{ $area->name }}</label>
    @endforeach
    </details>

    <label for="status_phones">Duty phones: receive help alerts and may text status (separate with commas)</label>
    <input id="status_phones" name="status_phones" value="{{ old('status_phones', $senders) }}" placeholder="0712 345678, 0722 345678">
    <p class="note">They text 1 (can receive), 2 (busy) or 3 (cannot receive) to the Nafasi number.</p>

    <label for="overflow">When they cannot receive, send people to</label>
    <select id="overflow" name="overflow_provider_id"><option value="">Nobody in particular</option>@foreach ($others as $o)<option value="{{ $o->id }}" @selected(old('overflow_provider_id', $provider->overflow_provider_id) == $o->id)>{{ $o->name }}</option>@endforeach</select>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked($sent ? old('is_active') : $provider->is_active)>Active</label>
    <p class="note">Changing the type, county, location, phone or abilities removes verification until you check again.</p>
    <button class="primary-btn">Save</button>
</form>

@if ($provider->exists)
    <h2>Current status</h2>
    @include('staff.status-buttons', ['action' => route('admin.providers.status', $provider)])

    <h2>Sign-ins for this provider</h2>
    @foreach ($users as $u)
        <p>{{ $u->name }} · {{ $u->email }}</p>
        <div class="actions">
            <form method="post" action="{{ route('admin.users.reset', $u) }}">@csrf<button>New password</button></form>
            <form method="post" action="{{ route('admin.users.destroy', $u) }}">@csrf @method('delete')<button>Remove</button></form>
        </div>
    @endforeach
    <form method="post" action="{{ route('admin.users.store', $provider) }}">
        @csrf
        <label for="uname">Person's name</label><input id="uname" name="name" required>
        <label for="uemail">Their email</label><input id="uemail" type="email" name="email" required>
        <label for="urole">Can</label><select id="urole" name="role"><option value="provider">Send status only</option><option value="facility_admin">Also edit details and manage staff</option><option value="dispatcher">Dispatcher (runs the dispatch desk)</option></select>
        <button class="primary-btn">Create sign-in</button>
    </form>
@endif
@endsection
