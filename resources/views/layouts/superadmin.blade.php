<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Superadmin') · QcomOS Control</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/qcomos.css') }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="logo"><span class="logo-mark">Q</span> QcomOS <span class="logo-badge">CONTROL</span></div>

        <div class="nav-section">Platform</div>
        <a class="nav-item {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}" href="{{ route('superadmin.dashboard') }}"><span class="ico">◧</span> Overview</a>
        <a class="nav-item {{ request()->routeIs('superadmin.clients.*') ? 'active' : '' }}" href="{{ route('superadmin.clients.index') }}" data-tour="clients-nav"><span class="ico">▦</span> Clients</a>
        <a class="nav-item {{ request()->routeIs('superadmin.billing.razorpay*') ? 'active' : '' }}" href="{{ route('superadmin.billing.razorpay') }}"><span class="ico">₹</span> Razorpay billing</a>
        <a class="nav-item {{ request()->routeIs('superadmin.ai-settings*') ? 'active' : '' }}" href="{{ route('superadmin.ai-settings') }}"><span class="ico">✦</span> AI assistant</a>
        <a class="nav-item {{ request()->routeIs('superadmin.leads.*') ? 'active' : '' }}" href="{{ route('superadmin.leads.index') }}"><span class="ico">✉</span> Website enquiries</a>
        <a class="nav-item {{ request()->routeIs('superadmin.blog.*') ? 'active' : '' }}" href="{{ route('superadmin.blog.index') }}"><span class="ico">▤</span> Blog content</a>

        <div class="nav-section">Operations</div>
        <a class="nav-item {{ request()->routeIs('superadmin.support.*') ? 'active' : '' }}" href="{{ route('superadmin.support.index') }}"><span class="ico">✉</span> Support desk</a>
        <a class="nav-item {{ request()->routeIs('superadmin.announcements*') ? 'active' : '' }}" href="{{ route('superadmin.announcements') }}"><span class="ico">📣</span> Announcements</a>
        <a class="nav-item {{ request()->routeIs('superadmin.jobs*') ? 'active' : '' }}" href="{{ route('superadmin.jobs') }}" data-tour="operations-nav"><span class="ico">⚙</span> Jobs & webhooks</a>
        <a class="nav-item {{ request()->routeIs('superadmin.feature-flags*') ? 'active' : '' }}" href="{{ route('superadmin.feature-flags') }}"><span class="ico">⚑</span> Feature flags</a>

        <div class="nav-section">Governance</div>
        <a class="nav-item {{ request()->routeIs('superadmin.audit') ? 'active' : '' }}" href="{{ route('superadmin.audit') }}" data-tour="audit-nav"><span class="ico">≡</span> Audit log</a>

        <div class="sidebar-foot">
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="avatar" style="background:#8B5CF6">{{ auth()->user()->initials() }}</span>
                <div>
                    <div style="color:#fff;font-weight:600;font-size:13px">{{ auth()->user()->name }}</div>
                    <div style="color:#5A6179;font-size:11.5px">Superadmin</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
                @csrf
                <button class="btn ghost sm" style="color:#8A91AC" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <div class="topbar">
            <div>
                <h1>@yield('title', 'Overview')</h1>
                <div class="crumb">@yield('crumb', 'Platform control centre')</div>
            </div>
            <div class="topbar-right"><button class="btn sm tour-help-button" type="button" data-tour-open aria-label="Open the guided tour" data-tour="help-button">? <span>Guided tour</span></button>@yield('topbar-actions')</div>
        </div>

        <div class="content" data-tour="workspace-content">
            @if(session('status'))
                <div class="flash ok">✓ {{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="flash err">⚠ {{ $errors->first() }}</div>
            @endif

            @yield('content')
        </div>
    </div>
</div>
@include('components.guided-tour', ['tourVariant' => 'superadmin'])
</body>
</html>
