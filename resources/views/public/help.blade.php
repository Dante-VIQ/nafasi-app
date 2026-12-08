@extends('public.layout')
@section('content')
<h1>{{ __('ui.help_title') }}</h1>
<p>{{ app()->getLocale() === 'sw' ? $need['sw'] : $need['label'] }}</p>
@include('public.lines')
<form method="post" action="{{ page('help.store') }}">
    @foreach ($origin as $k => $v)@if ($v !== null && $v !== '')<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
    <label for="phone">{{ __('ui.help_phone') }}</label>
    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" placeholder="0712 345678" value="{{ old('phone') }}" required>
    @if (! empty($problems['phone']) )<p class="warn" role="alert">{{ $problems["phone"] }}</p>@endif
    <label for="landmark">{{ __('ui.help_where') }}</label>
    <input id="landmark" name="landmark" maxlength="150" value="{{ old('landmark') }}" autocomplete="off">
    <p class="note">{{ __('ui.help_consent') }}</p>
    <button class="callbtn">{{ __('ui.help_send') }}</button>
</form>
@endsection
