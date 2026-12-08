@extends('public.layout')
@section('title', $case->child_name.' · Nafasi')
@section('content')
<h1>{{ __('ui.missing_heading', ['name' => $case->child_name]) }}{{ $case->age !== null ? ', '.$case->age : '' }}</h1>
@if ($case->photo_path)<img src="{{ route('missing.photo', [$case->ref, 'child']) }}" alt="{{ $case->child_name }}" class="mphoto">@endif
<p>{{ __('ui.missing_last_seen') }}: <strong>{{ $case->last_seen_place }}</strong>{{ $case->last_seen_at ? ', '.$case->last_seen_at->format('j M Y H:i') : '' }}</p>
@if ($case->description)<p>{{ $case->description }}</p>@endif
<p><a class="choice primary center" href="tel:{{ str_replace(' ', '', $case->contact_phone) }}">{{ __('ui.missing_call', ['phone' => $case->contact_phone]) }}</a></p>

@if ($case->person_authorised && ($case->person_photo_path || $case->person_description))
    <div class="card">
        <h2>{{ __('ui.missing_person') }}</h2>
        @if ($case->person_photo_path)<img src="{{ route('missing.photo', [$case->ref, 'person']) }}" alt="" class="mphoto">@endif
        @if ($case->person_description)<p>{{ $case->person_description }}</p>@endif
        <p class="warn">{{ __('ui.missing_dont_approach') }}</p>
    </div>
@endif

<h2>{{ __('ui.missing_saw') }}</h2>
@if ($sent)<p class="warn" role="status">{{ __('ui.missing_thanks') }}</p>@endif
@if (! empty($limited))<p class="warn" role="alert">{{ __('ui.missing_limited') }}</p>@endif
@if (! empty($invalid))<p class="warn" role="alert">{{ __('ui.missing_check') }}</p>@endif
<p class="note">{{ __('ui.missing_anon') }}</p>
<form method="post" action="{{ route('missing.sighting', $case->ref) }}{{ app()->getLocale() === 'sw' ? '?lang=sw' : '' }}">
    <label for="place">{{ __('ui.missing_place') }}</label><input id="place" name="place" required maxlength="150">
    <label for="seen_when">{{ __('ui.missing_when') }}</label><input id="seen_when" name="seen_when" maxlength="60">
    <label for="note">{{ __('ui.missing_note') }}</label><textarea id="note" name="note" maxlength="300"></textarea>
    <button class="choice primary center">{{ __('ui.missing_send') }}</button>
</form>
@endsection
