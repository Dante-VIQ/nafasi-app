@extends('staff.layout')
@section('title', 'Sign in')
@section('content')
<h1>Staff sign in</h1>
<form method="post" action="{{ route('login') }}">
    @csrf
    <label for="email">Email</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
    <label for="password">Password</label>
    <input id="password" type="password" name="password" autocomplete="current-password" required>
    <label class="check"><input type="checkbox" name="remember" value="1">Keep me signed in on this phone (not on a shared phone)</label>
    <button class="primary-btn">Sign in</button>
</form>
<p class="note">Looking for help? <a href="{{ route('home') }}">Go to the public page</a>.</p>
@endsection
