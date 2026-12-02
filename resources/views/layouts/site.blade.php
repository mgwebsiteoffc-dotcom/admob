<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'QcomOS — Growth OS for quick-commerce brands')</title>
    <meta name="description" content="@yield('meta_description', 'Blinkit ads automation and managed reconciliation for Indian D2C brands. Grow quick-commerce sales and recover every rupee of settlement leakage.')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large')">

    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:site_name" content="QcomOS">
    <meta property="og:title" content="@yield('title', 'QcomOS — Growth OS for quick-commerce brands')">
    <meta property="og:description" content="@yield('meta_description', 'Blinkit ads automation and managed reconciliation for Indian D2C brands.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('img/og-cover.svg') }}">
    <meta property="og:locale" content="en_IN">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'QcomOS — Growth OS for quick-commerce brands')">
    <meta name="twitter:description" content="@yield('meta_description', 'Blinkit ads automation and managed reconciliation for Indian D2C brands.')">
    <meta name="twitter:image" content="{{ asset('img/og-cover.svg') }}">

    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%235B54E8'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>Q</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/qcomos.css') }}">

    @stack('jsonld')
    <style>
        /* Public site chrome */
        .site-nav { background: #fff; border-bottom: 1px solid var(--line); position: sticky; top: 0; z-index: 50; }
        .site-nav-inner { max-width: 1180px; margin: 0 auto; padding: 0 24px; height: 62px; display: flex; align-items: center; gap: 26px; }
        .site-nav .logo { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 17px; color: var(--ink); letter-spacing: -.02em; }
        .site-nav .logo:hover { text-decoration: none; }
        .site-nav a.nav-link { color: var(--muted); font-size: 14px; font-weight: 500; }
        .site-nav a.nav-link:hover { color: var(--ink); text-decoration: none; }
        .site-nav .nav-cta { margin-left: auto; display: flex; gap: 10px; align-items: center; }
        .site-main { min-height: 60vh; }
        .site-footer { background: var(--dark); color: #8A91AC; margin-top: 80px; }
        .site-footer-inner { max-width: 1180px; margin: 0 auto; padding: 48px 24px 32px; }
        .site-footer a { color: #C7CBE0; font-size: 13.5px; }
        .site-footer a:hover { color: #fff; }
        .footer-grid { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 32px; }
        @media (max-width: 800px) { .footer-grid { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 760px) {
            .site-nav-inner { height: auto; min-height: 62px; padding: 10px 16px; gap: 10px 16px; flex-wrap: wrap; }
            .site-nav a.nav-link { font-size: 12.5px; }
            .site-nav .nav-cta { margin-left: auto; }
            .hero { padding: 58px 18px 42px; }
            .section { padding: 42px 18px; }
            .cta-band { padding: 34px 22px; border-radius: 14px; }
        }
        .footer-col h4 { color: #fff; font-size: 13px; font-weight: 700; margin-bottom: 12px; }
        .footer-col a { display: block; margin-bottom: 8px; }
        .footer-bottom { border-top: 1px solid rgba(255,255,255,.08); margin-top: 36px; padding-top: 20px; font-size: 12.5px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }

        .hero { max-width: 1180px; margin: 0 auto; padding: 84px 24px 60px; text-align: center; }
        .hero h1 { font-size: clamp(34px, 5vw, 54px); font-weight: 800; letter-spacing: -.03em; line-height: 1.08; }
        .hero .sub { font-size: 18px; color: var(--muted); max-width: 640px; margin: 20px auto 0; line-height: 1.6; }
        .hero .btn-row { justify-content: center; margin-top: 32px; }
        .hero .btn { padding: 12px 22px; font-size: 15px; }
        .pill { display: inline-flex; align-items: center; gap: 7px; background: var(--brand-soft); color: var(--brand); font-size: 12.5px; font-weight: 600; padding: 5px 13px; border-radius: 999px; margin-bottom: 22px; }
        .section { max-width: 1180px; margin: 0 auto; padding: 56px 24px; }
        .section-head { text-align: center; max-width: 660px; margin: 0 auto 40px; }
        .section-head h2 { font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
        .section-head p { color: var(--muted); margin-top: 12px; font-size: 15.5px; }
        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        @media (max-width: 900px) { .feature-grid { grid-template-columns: 1fr; } }
        .feature-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 26px; box-shadow: var(--sh); }
        .feature-card .ico { width: 42px; height: 42px; border-radius: 11px; background: var(--brand-soft); display: grid; place-items: center; font-size: 20px; margin-bottom: 14px; }
        .feature-card h3 { font-size: 16.5px; font-weight: 700; margin-bottom: 8px; }
        .feature-card p { color: var(--muted); font-size: 14px; line-height: 1.6; }
        .logo-strip { display: flex; justify-content: center; gap: 40px; flex-wrap: wrap; color: var(--faint); font-weight: 700; font-size: 15px; padding: 28px 24px; }
        .cta-band { background: linear-gradient(135deg, #1B1440, #2D1B69); border-radius: 20px; color: #fff; padding: 48px; text-align: center; max-width: 1130px; margin: 0 auto; }
        .cta-band h2 { font-size: 28px; font-weight: 800; letter-spacing: -.02em; }
        .cta-band p { color: #B8BCE0; margin: 12px auto 24px; max-width: 520px; }
        .cta-band .btn { border: none; }
        .pricing-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px; }
        .article { max-width: 720px; margin: 0 auto; padding: 48px 24px; }
        .article h1 { font-size: 32px; font-weight: 800; letter-spacing: -.02em; line-height: 1.2; margin-bottom: 14px; }
        .article .byline { color: var(--muted); font-size: 13.5px; margin-bottom: 32px; display: flex; gap: 10px; align-items: center; }
        .article h2 { font-size: 21px; font-weight: 700; margin: 32px 0 12px; letter-spacing: -.01em; }
        .article p, .article li { color: #2A3049; font-size: 15.5px; line-height: 1.75; margin-bottom: 14px; }
        .article ul, .article ol { padding-left: 22px; margin-bottom: 16px; }
        .article blockquote { border-left: 3px solid var(--brand); padding: 4px 0 4px 18px; color: var(--muted); font-style: italic; margin: 20px 0; }
        .faq-item { border: 1px solid var(--line); border-radius: 12px; padding: 18px 22px; background: #fff; margin-bottom: 12px; }
        .faq-item h3 { font-size: 15.5px; font-weight: 700; margin-bottom: 6px; }
        .faq-item p { color: var(--muted); font-size: 14px; line-height: 1.65; }
        .blog-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .blog-card { background: #fff; border: 1px solid var(--line); border-radius: var(--radius); padding: 24px; box-shadow: var(--sh); display: flex; flex-direction: column; }
        .blog-card h3 { font-size: 17px; font-weight: 700; line-height: 1.4; margin: 10px 0 8px; }
        .blog-card h3 a { color: var(--ink); }
        .blog-card p { color: var(--muted); font-size: 13.5px; flex: 1; }
        .blog-card .meta { font-size: 12px; color: var(--faint); margin-top: 14px; }
        .tag { font-size: 11px; font-weight: 700; color: var(--brand); background: var(--brand-soft); border-radius: 6px; padding: 3px 8px; margin-right: 6px; }
    </style>
</head>
<body>
<nav class="site-nav" aria-label="Main navigation">
    <div class="site-nav-inner">
        <a class="logo" href="{{ route('site.home') }}"><span class="logo-mark">Q</span> QcomOS</a>
        <a class="nav-link" href="{{ route('site.feature', 'adpilot') }}">AdPilot</a>
        <a class="nav-link" href="{{ route('site.feature', 'reconpilot') }}">ReconPilot</a>
        <a class="nav-link" href="{{ route('site.feature', 'managed-reconciliation') }}">Managed service</a>
        <a class="nav-link" href="{{ route('site.pricing') }}">Pricing</a>
        <a class="nav-link" href="{{ route('site.blog') }}">Blog</a>
        <a class="nav-link" href="{{ route('site.faq') }}">FAQ</a>
        <div class="nav-cta">
            @auth
                <a class="btn primary sm" href="{{ auth()->user()->is_superadmin ? route('superadmin.dashboard') : route('app.dashboard') }}">Go to dashboard</a>
            @else
                <a class="nav-link" href="{{ route('login') }}">Sign in</a>
                <a class="btn primary sm" href="{{ route('register') }}">Start free trial</a>
            @endauth
        </div>
    </div>
</nav>

<main class="site-main">
    @if(session('status'))
        <div class="section" style="padding-bottom:0"><div class="flash ok">✓ {{ session('status') }}</div></div>
    @endif
    @if($errors->any())
        <div class="section" style="padding-bottom:0"><div class="flash err">⚠ {{ $errors->first() }}</div></div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="site-footer-inner">
        <div class="footer-grid">
            <div class="footer-col">
                <div style="display:flex;align-items:center;gap:9px;color:#fff;font-weight:800;font-size:16px;margin-bottom:12px"><span class="logo-mark">Q</span> QcomOS</div>
                <p style="font-size:13px;max-width:300px;line-height:1.6">Growth OS for quick-commerce brands. Blinkit ads automation, settlement reconciliation and a managed recovery service — built for Indian D2C.</p>
            </div>
            <div class="footer-col">
                <h4>Product</h4>
                <a href="{{ route('site.feature', 'adpilot') }}">AdPilot — ads automation</a>
                <a href="{{ route('site.feature', 'reconpilot') }}">ReconPilot — reconciliation</a>
                <a href="{{ route('site.feature', 'managed-reconciliation') }}">Managed reconciliation</a>
                <a href="{{ route('site.pricing') }}">Pricing</a>
            </div>
            <div class="footer-col">
                <h4>Resources</h4>
                <a href="{{ route('site.blog') }}">Blog</a>
                <a href="{{ route('site.faq') }}">FAQ</a>
                <a href="{{ route('site.contact') }}">Contact us</a>
                <a href="{{ route('site.sitemap') }}">Sitemap</a>
            </div>
            <div class="footer-col">
                <h4>Get started</h4>
                <a href="{{ route('register') }}">Start free trial</a>
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('site.contact') }}">Book a demo</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© {{ date('Y') }} QcomOS. Made in India for quick-commerce brands.</span>
            <span>Blinkit-first · Zepto &amp; Instamart reconciliation</span>
        </div>
    </div>
</footer>
</body>
</html>
