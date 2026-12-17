<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | Portfolio admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="bar">
    <a href="{{ route('admin.dashboard') }}"><strong>Admin</strong></a>
    <a href="{{ route('admin.settings') }}">Site info</a>
    @foreach (config('admin.resources') as $key => $r)
        <a href="{{ route('admin.index', $key) }}">{{ $r['label'] }}</a>
    @endforeach
    <span class="grow"></span>
    @php($ownedPortfolio = request()->attributes->get('portfolio'))
    @if ($ownedPortfolio && $ownedPortfolio->status === 'published')
        <a href="{{ app(\App\Support\DeploymentMode::class)->publicUrl($ownedPortfolio) }}" target="_blank" rel="noopener">View site</a>
    @endif
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Log out</button></form>
</div>
<div class="wrap">
    @if (session('ok'))<div class="flash" role="status">{{ session('ok') }}</div>@endif
    @yield('content')
</div>
</body>
</html>
