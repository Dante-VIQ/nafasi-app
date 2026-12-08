<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Staff') · Nafasi</title>
    <link rel="stylesheet" href="/app.css">
</head>
<body>
<header>
    <a class="brand" href="{{ route('staff.home') }}">Nafasi staff</a>
    @auth
    <nav class="nav">
        @if (auth()->user()->canDispatch())<a href="{{ route('dispatch.board') }}">Dispatch</a><a href="{{ route('dispatch.units') }}">Units</a><a href="{{ route('dispatch.times') }}">Response times</a>@endif
        @if (auth()->user()->isOfficer() && config('nafasi.missing.enabled'))<a href="{{ route('missing.index') }}">Missing child alerts</a>@endif
        @if (auth()->user()->isAdmin())
            <a href="{{ route('admin.officers') }}">Officers</a>
            <a href="{{ route('admin.providers') }}">Providers</a>
            <a href="{{ route('admin.areas') }}">Areas</a>
            <a href="{{ route('admin.gaps') }}">Gaps</a>
        @endif
        @if (auth()->user()->isFacilityAdmin())<a href="{{ route('facility.edit') }}">Our details</a>@endif
        <a href="{{ route('staff.password') }}">Password</a>
        <form method="post" action="{{ route('staff.logout') }}">@csrf<button class="link">Sign out</button></form>
    </nav>
    @endauth
</header>
<main>
    @if (session('done'))<p class="warn" role="status">{{ session('done') }}</p>@endif
    @if (session('password'))<p class="warn">Password (shown once, give it to them privately): <strong class="secret">{{ session('password') }}</strong></p>@endif
    @if ($errors->any())<div class="warn" role="alert">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @yield('content')
</main>
</body>
</html>
