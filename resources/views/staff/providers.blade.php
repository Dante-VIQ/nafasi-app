@extends('staff.layout')
@section('title', 'Providers')
@section('content')
<h1>Providers</h1>
@if ($waiting->isNotEmpty())
<div class="warn" role="status">
    <strong>{{ $waiting->count() }} {{ Str::plural('listing', $waiting->count()) }} waiting for your check</strong> (hidden from the public until verified):
    @foreach ($waiting as $w)<a href="{{ route('admin.providers.edit', $w) }}">{{ $w->name }}</a>{{ $loop->last ? '' : ', ' }}@endforeach
</div>
@endif
<p><a href="{{ route('admin.providers.create') }}">Add a provider</a></p>
<div class="table"><table>
<tr><th>Name</th><th>County</th><th>Public</th><th>Status</th><th>Reports, last {{ \App\Nafasi\Outcomes::WINDOW_DAYS }} days</th></tr>
@forelse ($providers as $p)
<tr>
    <td><a href="{{ route('admin.providers.edit', $p) }}">{{ $p->name }}</a></td>
    <td>{{ $p->county }}</td>
    <td>{{ ! $p->is_active ? 'Off' : ($p->verified_on ? 'Yes, checked '.$p->verified_on->toDateString() : 'No, unverified') }}</td>
    <td>{{ __('ui.status.'.($p->freshStatus(now()) ?? 'unconfirmed')) }}</td>
    @php $o = $outcomes[$p->id] ?? []; @endphp
    <td>
        @if ($o)
            {{ $o['helped'] ?? 0 }} helped · {{ $o['not_helped'] ?? 0 }} not really ·
            <span class="{{ ($o['turned_away'] ?? 0) >= \App\Nafasi\Outcomes::FLAG_AT ? 'flag' : '' }}">{{ $o['turned_away'] ?? 0 }} turned away{{ ($o['turned_away'] ?? 0) >= \App\Nafasi\Outcomes::FLAG_AT ? ': call and check' : '' }}</span>
        @else — @endif
    </td>
</tr>
@empty
<tr><td colspan="5">No providers yet.</td></tr>
@endforelse
</table></div>
@endsection
