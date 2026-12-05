@extends('staff.layout')
@section('title', 'Password')
@section('content')
<h1>Change password</h1>
<form method="post" action="{{ route('staff.password') }}">
    @csrf @method('put')
    <label for="c">Current password</label><input id="c" type="password" name="current_password" autocomplete="current-password" required>
    <label for="p">New password (12 characters or more)</label><input id="p" type="password" name="password" autocomplete="new-password" minlength="12" required>
    <label for="q">New password again</label><input id="q" type="password" name="password_confirmation" autocomplete="new-password" required>
    <button class="primary-btn">Change password</button>
</form>
@endsection
