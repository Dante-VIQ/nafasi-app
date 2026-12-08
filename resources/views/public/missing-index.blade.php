@extends('public.layout')
@section('title', __('ui.missing_title').' · Nafasi')
@section('content')
<h1>{{ __('ui.missing_title') }}</h1>
<p class="note">{{ __('ui.missing_issued') }}</p>
@forelse ($cases as $c)
    <a class="card linkcard" href="{{ page('missing.public.show', ['ref' => $c->ref]) }}">
        <h2>{{ $c->child_name }}{{ $c->age !== null ? ', '.$c->age : '' }}</h2>
        <p>{{ __('ui.missing_last_seen') }}: {{ $c->last_seen_place }}</p>
    </a>
@empty
    <p>{{ __('ui.missing_none') }}</p>
@endforelse
@endsection
