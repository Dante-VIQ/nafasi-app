@extends('staff.layout')
@section('title', 'Officers')
@section('content')
<h1>Officers who can issue missing-child alerts</h1>
<p class="note">Create a sign-in only after you have checked the person's ID and that they work for the agency. Only police and child-protection officers may issue alerts.</p>
@forelse ($officers as $o)
    <div class="card">
        <p><strong>{{ $o->name }}</strong> · {{ $agencies[$o->agency] ?? $o->agency }} · {{ $o->email }}</p>
        <form method="post" action="{{ route('admin.users.reset', $o) }}">@csrf<button class="choice">New password</button></form>
        <form method="post" action="{{ route('admin.users.destroy', $o) }}">@csrf @method('DELETE')<button class="choice">Remove access</button></form>
    </div>
@empty
    <p>No officers yet.</p>
@endforelse
<h2>Add an officer</h2>
<form method="post" action="{{ route('admin.officers.store') }}">@csrf
    <label for="name">Name</label><input id="name" name="name" required maxlength="100" value="{{ old('name') }}">
    <label for="email">Email</label><input id="email" name="email" type="email" required maxlength="150" value="{{ old('email') }}">
    <label for="agency">Agency</label>
    <select id="agency" name="agency" required>@foreach ($agencies as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select>
    <button class="choice primary center">Create sign-in</button>
</form>
@endsection
