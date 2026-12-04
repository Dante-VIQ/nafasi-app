<form method="post" action="{{ $action }}">
    @csrf
    <button class="choice" name="status" value="available">Can receive</button>
    <button class="choice fire" name="status" value="busy">Busy</button>
    <button class="choice security" name="status" value="cannot_receive">Cannot receive</button>
</form>
@if ($latest = $provider->latestStatus)
    <p>Last sent: <strong>{{ __('ui.status.'.$latest->status) }}</strong>, {{ $latest->reported_at->diffForHumans() }}.
    @unless ($provider->freshStatus(now()))<br>This has expired. The public sees “unconfirmed”.@endunless</p>
@else
    <p>Nothing sent yet. The public sees “unconfirmed”.</p>
@endif
<p class="note">A status lasts {{ config('nafasi.status_fresh_hours') }} hours.</p>
