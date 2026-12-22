@extends('layouts.site')

@section('title', 'QcomOS — Grow your brand across quick commerce')
@section('meta_description', 'Grow quick-commerce sales with clearer campaign workflows, product and city sales insights, and payout reconciliation for brands. Bring growth, commerce and finance teams onto one operating view.')
@section('og_type', 'website')

@push('jsonld')
<script type="application/ld+json">
{
  "@@context":"https://schema.org",
  "@@type":"Organization",
  "name":"QcomOS",
  "url":"{{ route('site.home') }}",
  "logo":"{{ asset('img/og-cover.svg') }}",
  "description":"QcomOS helps consumer brands coordinate campaign workflows, understand quick-commerce sales by product and city, and review marketplace payouts.",
  "contactPoint":{"@@type":"ContactPoint","contactType":"sales","url":"{{ route('site.contact') }}","availableLanguage":["English","Hindi"]}
}
</script>
<script type="application/ld+json">
{"@@context":"https://schema.org","@@type":"WebSite","name":"QcomOS","url":"{{ route('site.home') }}"}
</script>
<script type="application/ld+json">
{
  "@@context":"https://schema.org",
  "@@type":"FAQPage",
  "mainEntity":[
    @foreach($faqs as $faq)
    {"@@type":"Question","name":{!! json_encode($faq['q']) !!},"acceptedAnswer":{"@@type":"Answer","text":{!! json_encode($faq['a']) !!}}}@if(!$loop->last),@endif
    @endforeach
  ]
}
</script>
@endpush

@section('content')
<div class="qcom-vision-site">
    <header class="vision-hero">
        <div class="vision-hero-grid" aria-hidden="true"></div>
        <div class="vision-hero-glow glow-one" aria-hidden="true"></div>
        <div class="vision-hero-glow glow-two" aria-hidden="true"></div>
        <div class="vision-hero-inner">
            <div class="vision-copy">
                <span class="vision-eyebrow"><i></i> BUILT FOR QUICK-COMMERCE BRAND TEAMS</span>
                <h1>Grow on quick commerce.<br><em>Run the numbers with confidence.</em></h1>
                <p class="vision-lede">Bring Blinkit campaign decisions, product and city sales, and marketplace payouts into one clearer rhythm. QcomOS helps your growth, commerce and finance teams see what needs attention and decide what to do next.</p>
                <div class="vision-actions"><a class="btn vision-primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Book a brand walkthrough <span>↗</span></a><a class="vision-text-link" href="{{ route('site.solutions.index') }}">Find your growth solution <span>→</span></a></div>
                <div class="vision-proofline"><span><b>01</b> Campaign visibility and control</span><span><b>02</b> Sales and payout clarity</span></div>
            </div>
            <div class="vision-stage" aria-label="Illustration of the QcomOS commerce operations workspace">
                <div class="stage-ambient-ring ring-a"></div><div class="stage-ambient-ring ring-b"></div>
                <div class="stage-caption"><span>THE BRAND TEAM WORKSPACE</span><span>01 — 03</span></div>
                <div class="stage-window">
                    <div class="stage-window-top"><div class="stage-logo">Q</div><div class="stage-window-title"><strong>Commerce control room</strong><small>Illustrative view of brand team workflows</small></div><div class="stage-window-menu"><i></i><i></i><i></i></div></div>
                    <div class="stage-window-tabs"><span class="is-on">OPERATIONS</span><span>MEDIA</span><span>SALES</span><span>FINANCE</span></div>
                    <div class="stage-signal-label"><span>TEAM PRIORITY</span><span>BRAND CONTEXT</span><span>SOURCE</span></div>
                    <div class="stage-signal-row"><span class="stage-symbol symbol-media">↗</span><span class="stage-name"><b>Blinkit campaigns</b><small>Performance · bids · creative</small></span><span class="stage-source source-api">CAMPAIGNS</span><span class="stage-status"><i></i> Blinkit</span></div>
                    <div class="stage-signal-row"><span class="stage-symbol symbol-sales">⌁</span><span class="stage-name"><b>Sales by city</b><small>Products · units · trends</small></span><span class="stage-source">SALES VIEW</span><span class="stage-status status-file"><i></i> Report</span></div>
                    <div class="stage-signal-row"><span class="stage-symbol symbol-finance">⇄</span><span class="stage-name"><b>Marketplace payouts</b><small>Expected vs received</small></span><span class="stage-source">FINANCE VIEW</span><span class="stage-status status-file"><i></i> Report</span></div>
                    <div class="stage-flow"><span>SEE WHAT IS HAPPENING</span><i></i><span>UNDERSTAND WHY</span><i></i><span>DECIDE WHAT IS NEXT</span></div>
                    <div class="stage-bottom-note"><span class="stage-shield">✓</span><span>Stay in control of every decision.<small>Clarity for growth, commerce and finance.</small></span><span class="stage-live-label">MADE FOR BRANDS</span></div>
                </div>
                <div class="stage-float float-left"><span class="float-orb">01</span><span>Workflows for your team<small>Clear about each data source</small></span></div>
                <div class="stage-float float-right"><span class="float-check">↗</span><span>Useful brand context<small>Before the next action</small></span></div>
                <div class="stage-vertical-label">SIGNAL → CONTEXT → DECISION</div>
            </div>
        </div>
        <div class="vision-scroll-cue"><span></span> THE CHALLENGE IS MAKING EVERY BRAND SIGNAL USEFUL.</div>
    </header>

    <section class="vision-sourcebar" aria-label="Teams and business areas supported by QcomOS">
        <div class="vision-sourcebar-label"><span class="tiny-kicker">ONE BRAND. THREE CONNECTED TEAMS.</span><strong>Make every review<br>more useful.</strong></div>
        <div class="vision-sourcebar-item"><span class="source-glyph glyph-orange">G</span><span><b>Growth &amp; media</b><small>Make smarter campaign decisions</small></span></div>
        <div class="vision-sourcebar-item"><span class="source-glyph glyph-violet">C</span><span><b>Commerce &amp; sales</b><small>See what moves by product and city</small></span></div>
        <div class="vision-sourcebar-item"><span class="source-glyph glyph-green">F</span><span><b>Finance &amp; operations</b><small>Keep payout differences in view</small></span></div>
    </section>

    <section class="vision-friction" aria-labelledby="friction-title">
        <div class="vision-section-heading"><span class="vision-section-index">01 / WHERE BRAND TEAMS LOSE TIME</span><h2 id="friction-title">Quick commerce moves fast.<br><em>Your team needs a clearer view.</em></h2><p>When campaign, sales and payout information sits in different places, it takes longer to spot what matters and agree on what to do next.</p></div>
        <div class="friction-grid">
            <article class="friction-card"><div class="friction-topline"><span>GROWTH / MEDIA</span><span>01</span></div><div class="friction-illustration media-illustration"><span class="mini-window"><i></i><i></i><i></i><b>Blinkit campaign review</b></span><span class="mini-window mini-window-back"><i></i><i></i><b>Keyword shortlist</b></span><span class="friction-question">What changed?<br>What should we check?</span></div><h3>Campaign work lives across tabs.</h3><p>Campaign status, keyword ideas, bids and creative tasks can become a chain of screenshots and spreadsheets. Teams need the account context before they change anything.</p><a href="{{ route('site.solutions.show', 'blinkit-campaign-management') }}">See the Blinkit workflow <span>↗</span></a></article>
            <article class="friction-card"><div class="friction-topline"><span>BRAND / SALES</span><span>02</span></div><div class="friction-illustration sales-illustration"><div class="mini-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="bars-tag">CITY × PRODUCT × WEEK</span></div><h3>Totals hide the operating story.</h3><p>A monthly sales total cannot tell a team which product or city moved. Rebuilding pivots each review slows the conversation and makes comparisons inconsistent.</p><a href="{{ route('site.solutions.show', 'quick-commerce-sales-analytics') }}">See the sales workflow <span>↗</span></a></article>
            <article class="friction-card"><div class="friction-topline"><span>FINANCE / OPS</span><span>03</span></div><div class="friction-illustration finance-illustration"><div class="recon-line"><span>Expected</span><b>₹ —</b></div><div class="recon-line"><span>Received</span><b>₹ —</b></div><div class="recon-delta"><span>Difference to review</span><b>?</b></div></div><h3>Payout exceptions get buried.</h3><p>Settlement summaries can look plausible while order-level rows differ. Without an exception owner, evidence trail and next step, follow-up becomes hard to manage.</p><a href="{{ route('site.solutions.show', 'quick-commerce-settlement-reconciliation') }}">See the settlement workflow <span>↗</span></a></article>
        </div>
    </section>

    <section class="vision-error-map" aria-labelledby="error-map-title">
        <div class="error-map-heading"><span class="vision-section-index">BRAND TEAM CHECKLIST</span><h2 id="error-map-title">The details behind every good decision.</h2><p>Use these practical checks to ground a review—not as a claim that every brand or marketplace has an issue.</p></div>
        <div class="error-map-grid">
            <article><span>CHECK 01</span><h3>Spend meets stock</h3><p>A campaign can keep drawing attention when a product’s availability has changed. Check current stock and city coverage before increasing media.</p><a href="{{ route('site.feature', 'adpilot') }}">Campaign workflow <b>↗</b></a></article>
            <article><span>CHECK 02</span><h3>Reports agree on the period</h3><p>Order dates, payout dates, time zones and export windows may not describe the same slice of activity. Normalize them before comparing.</p><a href="{{ route('site.feature', 'salespilot') }}">Sales reporting <b>↗</b></a></article>
            <article><span>CHECK 03</span><h3>Compare like with like</h3><p>Duplicate entries, missing fields or different sales definitions can make a tidy chart misleading. Check the report period and source before drawing conclusions.</p><a href="{{ route('site.feature', 'salespilot') }}">Sales reporting guide <b>↗</b></a></article>
            <article><span>CHECK 04</span><h3>A payout difference has evidence</h3><p>Fees, returns, timing and adjustments can all explain a variance. Tie a difference to its order reference and source record before raising a claim.</p><a href="{{ route('site.feature', 'reconpilot') }}">Settlement review <b>↗</b></a></article>
        </div>
    </section>

    <section class="vision-future" aria-labelledby="future-title">
        <div class="future-top"><div><span class="vision-section-index">02 / THE 2028 COMMERCE SHIFT</span><h2 id="future-title">The next advantage won’t come from another dashboard.</h2></div><p>It will come from connecting the context behind a decision: where demand is, what can be sold, what media costs and what finance actually receives.</p></div>
        <div class="future-axes">
            <article><span class="axis-number">A</span><span class="axis-coordinate">DISCOVERY → TRANSACTION</span><h3>Retail media becomes an operating channel.</h3><p>As product discovery and purchase converge inside commerce platforms, brands need a clearer bridge between media choices and day-to-day trading decisions.</p><div class="axis-bottom"><span class="axis-line"></span><span>MEDIA / MERCHANDISING</span></div></article>
            <article><span class="axis-number">B</span><span class="axis-coordinate">SIGNAL → CONTEXT</span><h3>One metric is never the whole answer.</h3><p>Spend without margin context, sales without availability context, or payouts without order evidence can all point teams in the wrong direction.</p><div class="axis-bottom"><span class="axis-line"></span><span>DATA / DECISION QUALITY</span></div></article>
            <article><span class="axis-number">C</span><span class="axis-coordinate">AUTOMATION → ACCOUNTABILITY</span><h3>Fast action still needs a human-readable trail.</h3><p>The more commerce operations scale, the more important it becomes to see the source, the rule, the owner and what happened next.</p><div class="axis-bottom"><span class="axis-line"></span><span>CONTROL / CONFIDENCE</span></div></article>
        </div>
        <div class="future-disclaimer"><span>↗</span><p><b>Our 2028 vision—not a claim that every capability is live today.</b> QcomOS currently supports the workflows and data sources described on this site. New platform connections are not implied.</p></div>
    </section>

    <section class="vision-products" id="products" aria-labelledby="products-title">
        <div class="vision-section-heading"><span class="vision-section-index">03 / WHAT YOU CAN USE TODAY</span><h2 id="products-title">Tools for growth, sales<br><em>and marketplace payouts.</em></h2><p>Start with your team’s priority. Each tool has a clear scope and shows where its information comes from.</p></div>
        <div class="vision-product-grid">
            <article class="vision-product-card product-media-card"><div class="product-card-header"><span class="vision-product-number">Q / 01</span><span class="product-live-tag"><i></i> CAMPAIGN WORKFLOWS</span></div><div class="product-art art-media"><div class="art-ring ring-outer"></div><div class="art-ring ring-inner"></div><span class="art-center">↗</span><span class="art-node node-a">CAMPAIGN</span><span class="art-node node-b">KEYWORD</span><span class="art-node node-c">CREATIVE</span><span class="art-node node-d">BID RANGE</span></div><div class="vision-product-copy"><span class="product-category">CAMPAIGN MANAGEMENT</span><h3>AdPilot</h3><p>Give your growth team a clearer way to review Blinkit campaigns, plan keyword and creative work, and make supported campaign changes.</p><ul><li>Review campaign performance and status</li><li>Plan with keyword ideas and bid guidance</li><li>Verify changes before moving on</li></ul><a href="{{ route('site.feature', 'adpilot') }}">Explore AdPilot <span>↗</span></a></div></article>
            <article class="vision-product-card product-sales-card"><div class="product-card-header"><span class="vision-product-number">Q / 02</span><span class="product-file-tag">YOUR SALES REPORT</span></div><div class="product-art art-sales"><div class="sales-orbit orbit-1"></div><div class="sales-orbit orbit-2"></div><div class="sales-orbit orbit-3"></div><span class="sales-node node-sku">PRODUCT</span><span class="sales-node node-city">CITY</span><span class="sales-node node-date">DATE</span><span class="sales-node node-category">CATEGORY</span><span class="sales-core">SALES<br>REPORT</span></div><div class="vision-product-copy"><span class="product-category">SALES &amp; CATEGORY INSIGHTS</span><h3>SalesPilot</h3><p>Help commerce teams spot what is changing across products, cities and time, and bring a focused view to trading reviews.</p><ul><li>See sales by product, city and category</li><li>Compare time periods and trends</li><li>Share a focused report with your team</li></ul><a href="{{ route('site.feature', 'salespilot') }}">Explore SalesPilot <span>↗</span></a></div></article>
            <article class="vision-product-card product-finance-card"><div class="product-card-header"><span class="vision-product-number">Q / 03</span><span class="product-file-tag">YOUR SETTLEMENT REPORT</span></div><div class="product-art art-finance"><div class="ledger-row"><span>EXPECTED</span><i></i><b>₹ ···</b></div><div class="ledger-row"><span>RECEIVED</span><i></i><b>₹ ···</b></div><div class="ledger-separator"><span>VARIANCE</span><i></i><b>REVIEW</b></div><div class="ledger-stamp">TRACE<br>THE<br>DIFFERENCE</div></div><div class="vision-product-copy"><span class="product-category">PAYOUT REVIEW</span><h3>ReconPilot</h3><p>Help finance teams find payout differences worth investigating, assign follow-up and keep each exception visible.</p><ul><li>Compare expected and received payouts</li><li>Review differences by order line</li><li>Track ownership and follow-up</li></ul><a href="{{ route('site.feature', 'reconpilot') }}">Explore ReconPilot <span>↗</span></a></div></article>
        </div>
    </section>

    <section class="vision-operating-model" aria-labelledby="model-title">
        <div class="model-header"><span class="vision-section-index">04 / FROM INFORMATION TO DECISIONS</span><h2 id="model-title">Make the next step clear to everyone.</h2><p>Keep the context visible and give growth, commerce and finance a practical way to review what comes next.</p></div>
        <div class="model-flow"><article><span class="model-step">01</span><div class="model-icon">⌁</div><span class="model-label">GATHER</span><h3>Start with information you trust.</h3><p>Connect an eligible Blinkit advertiser account, or bring in the sales and settlement reports your team already uses.</p></article><span class="model-connector">···················</span><article><span class="model-step">02</span><div class="model-icon">◉</div><span class="model-label">UNDERSTAND</span><h3>See the story behind the number.</h3><p>Review campaign, product, location, period and payout details rather than relying on one top-line metric.</p></article><span class="model-connector">···················</span><article><span class="model-step">03</span><div class="model-icon">↗</div><span class="model-label">ACT</span><h3>Choose a next step your team can own.</h3><p>Use supported campaign actions, assign a settlement exception or export the focused view. Verify external changes before retrying.</p></article></div>
    </section>

    <section class="vision-trust" aria-labelledby="trust-title">
        <div class="trust-vision-copy"><span class="vision-section-index">05 / TRUST IS A PRODUCT FEATURE</span><h2 id="trust-title">The future can be ambitious.<br><em>The claims should stay precise.</em></h2><p>For operational software, confidence comes from knowing what is connected, what is uploaded, what changed and what still needs human review.</p><a href="{{ route('site.trust') }}">Read QcomOS trust &amp; security notes <span>↗</span></a></div>
        <div class="trust-ledger"><div class="trust-ledger-head"><span>QCOMOS / OPERATING PRINCIPLES</span><span>05—08</span></div><article><b>01</b><span><strong>Show the source</strong><small>API or uploaded file—not a mystery feed.</small></span><i>↗</i></article><article><b>02</b><span><strong>Protect the connection</strong><small>Saved Blinkit access keys are encrypted.</small></span><i>↗</i></article><article><b>03</b><span><strong>Surface uncertainty</strong><small>Verify marketplace writes before retrying.</small></span><i>↗</i></article><article><b>04</b><span><strong>Earn every claim</strong><small>No invented logos, benchmarks or outcomes.</small></span><i>↗</i></article><div class="trust-ledger-foot"><span class="trust-ledger-dot"></span> PRODUCT BOUNDARIES ARE PART OF THE DESIGN</div></div>
    </section>

    <section class="vision-insights" aria-labelledby="insights-title">
        <div class="insights-heading"><div><span class="vision-section-index">06 / THINK CLEARER ABOUT COMMERCE</span><h2 id="insights-title">Notes for the people<br>running the numbers.</h2></div><a href="{{ route('site.blog') }}">All QcomOS insights <span>↗</span></a></div>
        <div class="vision-insight-grid">
            @foreach($latestPosts as $slug => $post)
                <article class="vision-insight-card"><div class="insight-meta"><span>{{ implode(' / ', array_slice($post['tags'], 0, 2)) }}</span><span>{{ $post['reading_minutes'] }} MIN</span></div><h3><a href="{{ route('site.blog.post', $slug) }}">{{ $post['title'] }}</a></h3><p>{{ $post['description'] }}</p><a class="insight-arrow" href="{{ route('site.blog.post', $slug) }}" aria-label="Read {{ $post['title'] }}">↗</a></article>
            @endforeach
        </div>
    </section>

    <section class="vision-faq" aria-labelledby="faq-title"><div class="faq-vision-heading"><span class="vision-section-index">07 / NO GUESSWORK</span><h2 id="faq-title">Clear answers.<br><em>Before you connect anything.</em></h2><a href="{{ route('site.faq') }}">Visit all FAQs <span>↗</span></a></div><div class="faq-vision-list">@foreach($faqs as $faq)<details><summary><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><b>{{ $faq['q'] }}</b><i>+</i></summary><p>{{ $faq['a'] }}</p></details>@endforeach</div></section>

    <section class="vision-final-cta"><div class="final-cta-grid" aria-hidden="true"></div><span class="vision-section-index">START WITH YOUR BRAND’S PRIORITY</span><h2>Make your next quick-commerce move<br><em>with more clarity.</em></h2><p>Bring a question about campaigns, sales or marketplace payouts. We’ll show you what QcomOS can help your team do today—and be clear about where a brand account or your own reports are needed.</p><div class="vision-actions"><a class="btn vision-primary" href="{{ route('site.contact', ['interest' => 'demo']) }}">Talk with the QcomOS team <span>↗</span></a><a class="vision-text-link" href="{{ route('site.pricing') }}">See current plans <span>→</span></a></div></section>
</div>
@endsection
