@extends('staff.layout')
@section('title', 'Our details')
@section('content')
<h1>{{ $provider->name }}</h1>
<p>{{ $provider->verified_on && $provider->is_active ? 'Shown to the public. Checked '.$provider->verified_on->toDateString().'.' : 'Not shown to the public yet. Nafasi checks details before listing.' }}</p>

<form method="post" action="{{ route('facility.update') }}">
    @csrf @method('put')
    @php $sent = old('phone') !== null; @endphp
    @foreach (['phone' => 'Phone answered day and night', 'landmark' => 'Landmark', 'latitude' => 'Latitude', 'longitude' => 'Longitude'] as $field => $label)
        <label for="{{ $field }}">{{ $label }}</label>
        <input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $provider->$field) }}" @required($field !== 'landmark')>
    @endforeach

    <h2>What you can do</h2>
    @foreach (config('nafasi.capabilities') as $c)
        <label class="check"><input type="checkbox" name="capabilities[]" value="{{ $c }}" @checked(in_array($c, $sent ? old('capabilities', []) : ($provider->capabilities ?? [])))>{{ __("ui.can.$c") }}</label>
    @endforeach

    <details><summary>Requests you do not take</summary>
    @foreach (config('nafasi.needs') as $key => $need)
        <label class="check"><input type="checkbox" name="does_not_handle[]" value="{{ $key }}" @checked(in_array($key, $sent ? old('does_not_handle', []) : ($provider->does_not_handle ?? [])))>{{ $need['label'] }}</label>
    @endforeach
    </details>

    <h2>Hours and payment</h2>
    <label class="check"><input type="checkbox" name="open_24h" value="1" @checked($sent ? old('open_24h') : $provider->open_24h)>Open all day and night</label>
    <label for="opens_at">Opens</label><input id="opens_at" type="time" name="opens_at" value="{{ old('opens_at', $provider->opens_at) }}">
    <label for="closes_at">Closes</label><input id="closes_at" type="time" name="closes_at" value="{{ old('closes_at', $provider->closes_at) }}">
    <label for="payment">Payment accepted (for example: sha, cash)</label><input id="payment" name="payment" value="{{ old('payment', implode(', ', $provider->payment ?? [])) }}">

    <label for="status_phones">Duty phones: receive help alerts and may text 1, 2 or 3 for status (separate with commas)</label>
    <input id="status_phones" name="status_phones" value="{{ old('status_phones', $senders) }}" placeholder="0712 345678">

    <p class="warn">Changing the phone, location or abilities hides your listing until Nafasi has checked them again.</p>
    <button class="primary-btn">Save</button>
</form>

<h2>Staff sign-ins</h2>
@foreach ($users as $u)
    <p>{{ $u->name }} · {{ $u->email }} · {{ $u->role === 'facility_admin' ? 'administrator' : 'staff' }}</p>
    @if ($u->role === 'provider')
    <div class="actions">
        <form method="post" action="{{ route('facility.users.reset', $u) }}">@csrf<button>New password</button></form>
        <form method="post" action="{{ route('facility.users.destroy', $u) }}">@csrf @method('delete')<button>Remove</button></form>
    </div>
    @endif
@endforeach
<form method="post" action="{{ route('facility.users.store') }}">
    @csrf
    <label for="uname">Person's name</label><input id="uname" name="name" required>
    <label for="uemail">Their email</label><input id="uemail" type="email" name="email" required>
    <button class="primary-btn">Create staff sign-in</button>
</form>
@endsection
