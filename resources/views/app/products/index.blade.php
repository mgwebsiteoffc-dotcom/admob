@extends('layouts.app')

@section('title', 'Your products')
@section('crumb', 'Choose a workspace for your next task')

@section('content')
<section class="product-hub-hero">
    <div>
        <span class="product-hub-kicker">QcomOS · Quick-commerce growth suite</span>
        <h2>Everything your brand needs,<br>in one place.</h2>
        <p>Open a product to work on advertising, sales or settlements. Your plan controls which products are available to your team.</p>
    </div>
    <div class="hub-personal-default">
        <div>
            <strong>Your sign-in destination</strong>
            <span>{{ $defaultProduct ? config('qcomos.product_modules.'.$defaultProduct.'.name').' opens by default' : 'Your product overview opens at sign-in' }}</span>
        </div>
        <form method="POST" action="{{ route('app.products.default') }}">
            @csrf
            <input type="hidden" name="product" value="">
            <button class="btn sm" type="submit">Use product overview by default</button>
        </form>
    </div>
</section>

<div class="product-hub-heading">
    <div>
        <h2>Your products</h2>
        <p>{{ $products->count() }} product{{ $products->count() === 1 ? '' : 's' }} available on your plan</p>
    </div>
</div>

<div class="product-hub-grid">
    @foreach($products as $code => $product)
        <article class="product-tile accent-{{ $product['accent'] }}">
            <div class="product-tile-top">
                <span class="product-tile-icon">{{ $product['icon'] }}</span>
                @if($defaultProduct === $code)<span class="product-default-pill">Your default</span>@endif
                @if($product['state'] === 'preview')<span class="product-preview-pill">Coming soon</span>@endif
            </div>
            <span class="product-tile-eyebrow">{{ $product['eyebrow'] }}</span>
            <h3>{{ $product['name'] }}</h3>
            <p>{{ $product['description'] }}</p>
            <div class="product-tile-actions">
                <a class="btn primary" href="{{ route('app.products.open', $code) }}">{{ $product['state'] === 'preview' ? 'Explore product' : 'Open product' }} <span aria-hidden="true">→</span></a>
                @if($product['state'] === 'live' && $defaultProduct !== $code)
                    <form method="POST" action="{{ route('app.products.default') }}">
                        @csrf
                        <input type="hidden" name="product" value="{{ $code }}">
                        <button class="btn sm" type="submit">Make default</button>
                    </form>
                @endif
            </div>
        </article>
    @endforeach
</div>

<div class="product-hub-footnote">
    <span>🔒</span>
    <p>Only products included in your plan are shown. Ask your account owner or QcomOS support if you need access to another product.</p>
    <a href="{{ route('app.support.index') }}">Get help →</a>
</div>
@endsection
