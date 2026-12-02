<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · QcomOS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/qcomos.css') }}">
</head>
<body>
@php($org = app('currentOrganization'))
<div class="shell">
    <aside class="sidebar">
        <div class="logo"><span class="logo-mark">Q</span> QcomOS</div>

        <div class="nav-section">Growth</div>
        <a class="nav-item {{ request()->routeIs('app.dashboard') ? 'active' : '' }}" href="{{ route('app.dashboard') }}"><span class="ico">◧</span> Dashboard</a>
        <a class="nav-item {{ request()->routeIs('app.campaigns.*') ? 'active' : '' }}" href="{{ route('app.campaigns.index') }}"><span class="ico">▣</span> Campaigns</a>
        <a class="nav-item {{ request()->routeIs('app.automation.*') ? 'active' : '' }}" href="{{ route('app.automation.index') }}"><span class="ico">⚡</span> Automation</a>
        <a class="nav-item {{ request()->routeIs('app.reports.*') ? 'active' : '' }}" href="{{ route('app.reports.index') }}"><span class="ico">◫</span> Reports</a>

        <div class="nav-section">Reconciliation</div>
        <a class="nav-item {{ request()->routeIs('app.reconciliation.settlements') ? 'active' : '' }}" href="{{ route('app.reconciliation.settlements') }}"><span class="ico">⇄</span> Settlements</a>
        <a class="nav-item {{ request()->routeIs('app.reconciliation.exceptions*') ? 'active' : '' }}" href="{{ route('app.reconciliation.exceptions') }}"><span class="ico">⚠</span> Exceptions</a>
        <a class="nav-item {{ request()->routeIs('app.reconciliation.claims*') ? 'active' : '' }}" href="{{ route('app.reconciliation.claims') }}"><span class="ico">✦</span> Claims</a>
        <a class="nav-item {{ request()->routeIs('app.reconciliation.audit-packs*') ? 'active' : '' }}" href="{{ route('app.reconciliation.audit-packs') }}"><span class="ico">▤</span> Audit packs</a>
        <a class="nav-item {{ request()->routeIs('app.reconciliation.managed-service') ? 'active' : '' }}" href="{{ route('app.reconciliation.managed-service') }}"><span class="ico">✆</span> Managed service</a>

        <div class="nav-section">Workspace</div>
        <a class="nav-item {{ request()->routeIs('app.team.*') ? 'active' : '' }}" href="{{ route('app.team.index') }}"><span class="ico">⛨</span> Team</a>
        <a class="nav-item {{ request()->routeIs('app.support.*') ? 'active' : '' }}" href="{{ route('app.support.index') }}"><span class="ico">✉</span> Support</a>
        <a class="nav-item {{ request()->routeIs('app.settings.*', 'app.billing*') ? 'active' : '' }}" href="{{ route('app.settings.index') }}"><span class="ico">⚙</span> Settings</a>

        <div class="sidebar-foot">
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="avatar">{{ auth()->user()->initials() }}</span>
                <div style="min-width:0">
                    <div style="color:#fff;font-weight:600;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ auth()->user()->name }}</div>
                    <div style="color:#5A6179;font-size:11.5px">{{ $org?->name }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:12px">
                @csrf
                <button class="btn ghost sm" style="color:#8A91AC" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="main">
        @if(session('impersonator_id'))
            <div class="banner impersonate">
                <strong>Superadmin support access is active</strong> — you are viewing {{ $org?->name }} as {{ auth()->user()->email }}. Your actions are recorded.
                <form method="POST" action="{{ route('impersonation.stop') }}">@csrf<button class="btn sm" type="submit">Return to superadmin</button></form>
            </div>
        @endif

        @foreach(\App\Models\PlatformAnnouncement::where('is_active', true)->get()->filter->isLive() as $announcement)
            <div class="banner {{ $announcement->level === 'critical' ? 'critical' : ($announcement->level === 'warning' ? 'warning' : ($announcement->level === 'success' ? 'success' : 'info')) }}">
                <strong>{{ $announcement->title }}</strong> — {{ $announcement->body }}
            </div>
        @endforeach

        @if($org && $org->isTrialing())
            <div class="banner info">Trial ends {{ $org->trial_ends_at->diffForHumans() }}. <a href="{{ route('app.billing') }}"><strong>Choose a plan</strong></a></div>
        @elseif($org && $org->status === 'past_due')
            <div class="banner warning">Payment pending — your workspace is past due. <a href="{{ route('app.billing') }}"><strong>Resolve billing</strong></a></div>
        @endif

        <div class="topbar">
            <div>
                <h1>@yield('title', 'Dashboard')</h1>
                <div class="crumb">@yield('crumb', $org?->name)</div>
            </div>
            <div class="topbar-right">
                <span class="badge brand">{{ $org?->plan()['name'] ?? 'No plan' }}</span>
                @yield('topbar-actions')
            </div>
        </div>

        <div class="content">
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
</body>
</html>
