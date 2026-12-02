@extends('layouts.site')

@section('title', 'Contact QcomOS — demos, pricing and managed reconciliation')
@section('meta_description', 'Book a QcomOS demo, ask about pricing, or scope a managed reconciliation engagement for your quick-commerce brand. We reply within one business day.')

@section('content')
<section class="section">
    <div class="grid grid-2" style="align-items:start;max-width:980px;margin:0 auto">
        <div>
            <h1 style="font-size:34px;font-weight:800;letter-spacing:-.02em">Talk to us</h1>
            <p style="color:var(--muted);margin:14px 0 22px;font-size:15.5px;line-height:1.7">
                Whether you want to automate Blinkit ads, stop settlement leakage, or hand reconciliation to our
                ops team — tell us a little about your brand and we'll come back within one business day.
            </p>
            <div class="faq-item">
                <h3>What happens next?</h3>
                <p>We review your note, look at your category and scale, and either start your trial workspace or schedule a 30-minute scoping call for managed reconciliation.</p>
            </div>
            <div class="faq-item">
                <h3>Prefer to try it yourself first?</h3>
                <p>Start a free 14-day trial — connect Blinkit and see your campaigns in under a minute.</p>
                <p style="margin-top:10px"><a href="{{ route('register') }}">Start free trial →</a></p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('site.contact.submit') }}">
                    @csrf
                    <div class="form-row cols-2">
                        <div>
                            <label class="fl">Your name</label>
                            <input class="input" name="name" value="{{ old('name') }}" required maxlength="120">
                        </div>
                        <div>
                            <label class="fl">Work email</label>
                            <input class="input" type="email" name="email" value="{{ old('email') }}" required>
                        </div>
                    </div>
                    <div class="form-row cols-2">
                        <div>
                            <label class="fl">Phone</label>
                            <input class="input" name="phone" value="{{ old('phone') }}" maxlength="30">
                        </div>
                        <div>
                            <label class="fl">Brand / company</label>
                            <input class="input" name="company" value="{{ old('company') }}" maxlength="160">
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="fl">I'm interested in</label>
                            <select class="input" name="interest">
                                <option value="demo" @selected(old('interest') === 'demo')>A product demo</option>
                                <option value="pricing" @selected(old('interest') === 'pricing')>Pricing for my brand</option>
                                <option value="managed_service" @selected(old('interest') === 'managed_service')>Managed reconciliation service</option>
                                <option value="partnership" @selected(old('interest') === 'partnership')>Agency / partnership</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div>
                            <label class="fl">Anything else we should know?</label>
                            <textarea class="input" name="message" maxlength="2000" placeholder="e.g. monthly quick-com revenue, platforms you sell on, team size">{{ old('message') }}</textarea>
                        </div>
                    </div>
                    <button class="btn primary" type="submit" style="width:100%;justify-content:center;padding:11px">Send message</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
