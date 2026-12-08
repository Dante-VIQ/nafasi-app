@extends('staff.layout')
@section('title', 'Issue an alert')
@section('content')
<h1>Issue a missing child alert</h1>
<p class="note">The alert is public as soon as you submit. It lapses after {{ config('nafasi.missing.default_days') }} days unless you extend it, and is deleted when you mark the child found.</p>
<form method="post" action="{{ route('missing.store') }}" enctype="multipart/form-data">@csrf
    <label for="child_name">Child's name</label><input id="child_name" name="child_name" required maxlength="100" value="{{ old('child_name') }}">
    <label for="age">Age</label><input id="age" name="age" type="number" min="0" max="17" value="{{ old('age') }}">
    <label for="description">Description (clothes, height, marks)</label><textarea id="description" name="description" maxlength="600">{{ old('description') }}</textarea>
    <label for="last_seen_place">Last seen where</label><input id="last_seen_place" name="last_seen_place" required maxlength="150" value="{{ old('last_seen_place') }}">
    <label for="last_seen_at">Last seen when</label><input id="last_seen_at" name="last_seen_at" type="datetime-local" value="{{ old('last_seen_at') }}">
    <label for="contact_phone">Station number the public should call</label><input id="contact_phone" name="contact_phone" required value="{{ old('contact_phone') }}">
    <label for="photo">Photo of the child (JPG or PNG)</label><input id="photo" name="photo" type="file" accept="image/jpeg,image/png">

    <h2>Person police want to speak to (optional)</h2>
    <p class="note">Only if publishing this is authorised. The public page says police would like to speak to this person. It never calls anyone a suspect or abductor.</p>
    <label for="person_description">Description</label><textarea id="person_description" name="person_description" maxlength="400">{{ old('person_description') }}</textarea>
    <label for="person_photo">Photo (JPG or PNG)</label><input id="person_photo" name="person_photo" type="file" accept="image/jpeg,image/png">
    <label><input type="checkbox" name="person_authorised" value="1" @checked(old('person_authorised'))> Publishing this person's details is authorised</label>

    <label><input type="checkbox" name="authority" value="1" required> I am authorised to issue this alert under my agency's procedures</label>
    <button class="choice primary center">Publish alert</button>
</form>
@endsection
