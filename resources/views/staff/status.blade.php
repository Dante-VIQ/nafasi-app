@extends('staff.layout')
@section('content')
@if ($provider)
    <h1>{{ $provider->name }}</h1>
    <h2>Can you receive people now?</h2>
    @include('staff.status-buttons', ['action' => route('staff.status')])
    @unless ($provider->verified_on && $provider->is_active)<p class="warn">Your listing is not visible to the public yet.</p>@endunless
@else
    <p>Your account is not linked to a provider. Ask the administrator.</p>
@endif
@endsection
