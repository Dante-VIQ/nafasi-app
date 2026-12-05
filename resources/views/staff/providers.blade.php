@extends('staff.layout')
@section('title', 'Providers')
@section('content')
<h1>Providers</h1>
<p><a href="{{ route('admin.providers.create') }}">Add a provider</a></p>
<div class="table"><table>
<tr><th>Name</th><th>County</th><th>Public</th><th>Status</th></tr>
@forelse ($providers as $p)
<tr>
    <td><a href="{{ route('admin.providers.edit', $p) }}">{{ $p->name }}</a></td>
    <td>{{ $p->county }}</td>
    <td>{{ ! $p->is_active ? 'Off' : ($p->verified_on ? 'Yes, checked '.$p->verified_on->toDateString() : 'No, unverified') }}</td>
    <td>{{ __('ui.status.'.($p->freshStatus(now()) ?? 'unconfirmed')) }}</td>
</tr>
@empty
<tr><td colspan="4">No providers yet.</td></tr>
@endforelse
</table></div>
@endsection
