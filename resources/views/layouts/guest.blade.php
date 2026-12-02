<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') · QcomOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/qcomos.css') }}">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="logo"><span class="logo-mark">Q</span> QcomOS</div>
        <div class="auth-sub">@yield('subtitle')</div>

        @if($errors->any())
            <div class="flash err">⚠ {{ $errors->first() }}</div>
        @endif
        @if(session('status'))
            <div class="flash ok">✓ {{ session('status') }}</div>
        @endif

        @yield('content')
    </div>
</div>
</body>
</html>
