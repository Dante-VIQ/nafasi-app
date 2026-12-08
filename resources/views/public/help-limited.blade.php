@extends('public.layout')
@section('content')
<h1>{{ __('ui.help_limited') }}</h1>
@include('public.lines', ['lines' => collect($lines)->map(fn ($l) => ['when' => 'always'] + $l)->all()])
@endsection
