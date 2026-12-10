@extends('staff.layout')
@section('title', 'Units')
@section('content')
<h1>Units</h1>
@if ($errors->has('dispatch'))<p class="warn" role="alert">{{ $errors->first('dispatch') }}</p>@endif
@if (auth()->user()->isAdmin())<p><a href="{{ route('admin.units.create') }}">Add a unit</a></p>@endif
@forelse ($units as $u)
    <div class="card {{ $u->is_active ? '' : 'muted' }}">
        <h2>{{ $u->name }} <small>({{ str_replace('_', ' ', $u->kind) }}{{ $u->provider ? ', base: '.$u->provider->name : '' }})</small></h2>
        <p><strong>{{ str_replace('_', ' ', $u->status) }}</strong>{{ $u->status_at ? ', '.$u->status_at->diffForHumans() : '' }}{{ $u->incident ? ' · incident '.$u->incident->ref : '' }}
           · <a href="tel:{{ str_replace(' ', '', $u->phone) }}">{{ $u->phone }}</a></p>
        @if (config('nafasi.crew.enabled') && $u->crew_token)
            <details><summary>Crew link</summary><p class="note">Give this private link to the crew only. Anyone with it can update this unit.</p><p class="secret">{{ url('/crew/'.$u->crew_token) }}</p></details>
        @endif
        <div class="actions">
            @if ($u->status !== 'free' && $u->status !== 'out_of_service')
                <form method="post" action="{{ route('dispatch.release', $u) }}">@csrf<button>Mark free</button></form>
            @endif
            @if ($u->status === 'out_of_service')
                <form method="post" action="{{ route('dispatch.service', $u) }}">@csrf<input type="hidden" name="out" value="0"><button>Back in service</button></form>
            @elseif (! $u->current_incident_id)
                <form method="post" action="{{ route('dispatch.service', $u) }}">@csrf<input type="hidden" name="out" value="1"><button>Out of service</button></form>
            @endif
            @if (auth()->user()->isAdmin())<a href="{{ route('admin.units.edit', $u) }}">Edit</a>@endif
        </div>
    </div>
@empty
    <p>No units yet.</p>
@endforelse
@endsection
