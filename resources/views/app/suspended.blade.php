<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Workspace suspended · QcomOS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/qcomos.css') }}">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card" style="text-align:center">
        <div class="logo" style="justify-content:center"><span class="logo-mark">Q</span> QcomOS</div>
        <h1 style="font-size:20px;font-weight:800;margin:18px 0 8px">Workspace suspended</h1>
        <p style="color:var(--muted);font-size:14px;margin-bottom:8px">
            <strong>{{ $organization->name }}</strong> is currently suspended.
        </p>
        @if($organization->suspension_reason)
            <p style="color:var(--muted);font-size:13px;margin-bottom:18px">{{ $organization->suspension_reason }}</p>
        @endif
        <p style="color:var(--muted);font-size:13px;margin-bottom:22px">
            Contact your workspace owner or QcomOS support to reactivate. Your data is safe and nothing is deleted.
        </p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn" type="submit">Sign out</button>
        </form>
    </div>
</div>
</body>
</html>
