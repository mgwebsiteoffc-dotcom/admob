@extends('layouts.app')

@section('title', $module['name'])
@section('crumb', $module['eyebrow'].' · product preview')

@section('content')
<section class="module-preview accent-{{ $module['accent'] }}">
    <a class="module-preview-back" href="{{ route('app.products.index') }}">← All products</a>
    <span class="product-tile-icon">{{ $module['icon'] }}</span>
    <span class="product-tile-eyebrow">{{ $module['eyebrow'] }}</span>
    <h2>{{ $module['name'] }}</h2>
    <p>{{ $module['description'] }}</p>
    <span class="product-preview-pill">Coming soon</span>
    <div class="module-preview-bottom">
        <span>We’re shaping this product around the needs of quick-commerce brands.</span>
        <a class="btn primary" href="{{ route('app.support.index') }}">Tell us what you need</a>
    </div>
</section>
@endsection
