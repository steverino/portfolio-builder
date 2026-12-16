<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Log in | Portfolio admin</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<main class="login">
    <h1>Log in</h1>
    <form method="post" action="{{ url('/admin/login') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me logged in on this device</label>
        @error('email')<p class="err">{{ $message }}</p>@enderror
        <div class="actions"><button class="btn" type="submit">Log in</button></div>
    </form>
</main>
</body>
</html>
