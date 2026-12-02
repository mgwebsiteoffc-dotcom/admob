@extends('layouts.site')

@section('title', 'FAQ — QcomOS for quick-commerce brands')
@section('meta_description', 'Answers about QcomOS Blinkit campaign workflows, uploaded sales and settlement reports, scoped managed reconciliation, plan pricing and security controls.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "FAQPage",
    "mainEntity": [
        @foreach($faqs as $faq)
        {
            "@@type": "Question",
            "name": {!! json_encode($faq['q']) !!},
            "acceptedAnswer": {"@@type": "Answer", "text": {!! json_encode($faq['a']) !!}}
        }@if(! $loop->last),@endif
        @endforeach
    ]
}
</script>
@endpush

@section('content')
<section class="section">
    <div class="section-head">
        <h1 style="font-size:36px;font-weight:800;letter-spacing:-.02em">Frequently asked questions</h1>
        <p>Everything brands ask before starting on QcomOS.</p>
    </div>

    <div style="max-width:760px;margin:0 auto">
        @foreach($faqs as $faq)
            <div class="faq-item">
                <h2 style="font-size:15.5px;font-weight:700;margin-bottom:6px">{{ $faq['q'] }}</h2>
                <p>{{ $faq['a'] }}</p>
            </div>
        @endforeach

        <div class="card mt-lg">
            <div class="card-body" style="text-align:center">
                <strong>Still have questions?</strong>
                <p style="color:var(--muted);font-size:13.5px;margin:6px 0 12px">We reply within one business day.</p>
                <a class="btn primary" href="{{ route('site.contact') }}">Contact us</a>
            </div>
        </div>
    </div>
</section>
@endsection
