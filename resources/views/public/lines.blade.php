@if ($lines)
<div class="lines">
    @foreach ($lines as $line)
        <a class="line {{ $line['when'] === 'always' ? 'urgent' : '' }}" href="tel:{{ str_replace(' ', '', $line['number']) }}">
            <small>{{ $line['when'] === 'always' ? __('ui.call') : __('ui.call_if_danger') }} · {{ $line['label'] }}</small>
            <strong>{{ $line['number'] }}</strong>
            @unless ($line['verified'])<small>{{ __('ui.unverified_line') }}</small>@endunless
        </a>
    @endforeach
</div>
@endif
