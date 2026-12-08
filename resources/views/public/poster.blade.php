<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nafasi poster</title>
    <link rel="stylesheet" href="/app.css">
    <script src="/vendor/qrcode.js" defer></script>
    <script src="/poster.js" defer></script>
</head>
<body class="poster">
<div class="sheet">
    <h1>Nafasi</h1>
    <p class="big">{{ __('ui.poster_title', [], 'en') }}<br><span>{{ __('ui.poster_title', [], 'sw') }}</span></p>
    <p class="steps">{{ __('ui.poster_steps', [], 'en') }}<br><span>{{ __('ui.poster_steps', [], 'sw') }}</span></p>

    @if ($ussd)
        <p class="code">{{ $ussd }}</p>
        <p class="note">{{ __('ui.poster_dial', [], 'en') }} · {{ __('ui.poster_dial', [], 'sw') }}</p>
    @endif

    <div class="qr" data-qr="{{ $url }}" aria-label="QR code"></div>
    <p class="url">{{ $display }}</p>

    <div class="pair">
        <div class="line urgent"><small>{{ __('ui.medical', [], 'en') }} · {{ __('ui.medical', [], 'sw') }}</small><strong>922</strong></div>
        <div class="line urgent"><small>{{ __('ui.police', [], 'en') }} · {{ __('ui.police', [], 'sw') }}</small><strong>999</strong></div>
    </div>
    <p class="note">{{ __('ui.privacy', [], 'en') }}<br>{{ __('ui.privacy', [], 'sw') }}</p>
    <p class="noprint"><button type="button" id="print" class="primary-btn">Print</button></p>
</div>
</body>
</html>
