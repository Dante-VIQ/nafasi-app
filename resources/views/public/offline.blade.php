@extends('public.layout')
@section('content')
<h1>{{ __('ui.offline_title') }}</h1>
<p class="warn">{{ __('ui.offline_note') }}</p>
@php
    $catalogue = app(\App\Nafasi\NeedCatalogue::class);
    $all = collect($needs)->keys()->flatMap(fn ($k) => $catalogue->lines($k, 'Nakuru', true))->unique('number')
        ->map(fn ($l) => ['when' => 'always'] + $l)->values()->all();
@endphp
@include('public.lines', ['lines' => $all])
@endsection
