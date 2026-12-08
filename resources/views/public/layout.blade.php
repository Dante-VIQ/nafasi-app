<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b5d4b">
    <title>@yield('title', 'Nafasi')</title>
    <link rel="stylesheet" href="/app.css">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <script src="/app.js" defer></script>
</head>
<body>
<header>
    <a class="brand" href="{{ page('home') }}">Nafasi</a>
    @php $here = request()->isMethod('GET') ? request()->url() : (request()->route('need') ? route('need', ['need' => request()->route('need')]) : route('home')); @endphp
    <a href="{{ $here }}{{ app()->getLocale() === 'sw' ? '' : '?lang=sw' }}">{{ app()->getLocale() === 'sw' ? 'English' : 'Kiswahili' }}</a>
</header>
<main>@yield('content')</main>
<footer>{{ __('ui.privacy') }} · <a href="{{ route('login') }}" rel="nofollow">{{ __('ui.staff') }}</a></footer>
</body>
</html>
