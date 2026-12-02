@extends('layouts.site')

@section('title', 'Book a QcomOS call — product demos, pricing and quick-commerce recovery')
@section('meta_description', 'Tell us about your brand and request a 30-minute call with QcomOS. Choose a preferred date and time, or ask about AdPilot, SalesPilot, ReconPilot, pricing and managed reconciliation.')

@push('jsonld')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "ContactPage",
    "name": "Contact QcomOS",
    "description": "Request a product demo or a 30-minute call about quick-commerce growth and settlement recovery.",
    "url": "{{ route('site.contact') }}",
    "mainEntity": {"@@type": "Organization", "name": "QcomOS", "contactPoint": {"@@type": "ContactPoint", "contactType": "sales", "url": "{{ route('site.contact') }}", "availableLanguage": ["English", "Hindi"]}}
}
</script>
@endpush

@section('content')
<section class="section contact-page">
    <div class="contact-intro">
        <span class="pill">Talk with a quick-commerce specialist</span>
        <h1>Let’s talk about your brand’s next step.</h1>
        <p>Share a few details and we’ll connect you with the right person for a product walkthrough, pricing discussion or recovery scoping call.</p>
        <div class="contact-promise">
            <div><span>01</span><div><strong>Tell us what you need</strong><small>Choose a product or service and add a little context.</small></div></div>
            <div><span>02</span><div><strong>Pick a preferred time</strong><small>Request a 30-minute call in India Standard Time.</small></div></div>
            <div><span>03</span><div><strong>We confirm by email</strong><small>Our team follows up within one business day.</small></div></div>
        </div>
        <div class="faq-item contact-trial-card">
            <h3>Prefer to explore on your own?</h3>
            <p>Start a free 14-day trial and see how QcomOS fits your brand.</p>
            <a class="btn sm" href="{{ route('register') }}">Start free trial →</a>
        </div>
    </div>

    <div class="card contact-form-card">
        <div class="card-body">
            <div class="contact-form-heading">
                <h2>Request details or schedule a call</h2>
                <p>Fields marked with * are required. Your preferred time is a request; we’ll confirm it with you.</p>
            </div>
            <form method="POST" action="{{ route('site.contact.submit') }}">
                @csrf
                <div class="form-row cols-2">
                    <div>
                        <label class="fl" for="lead-name">Your name *</label>
                        <input id="lead-name" class="input" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name">
                    </div>
                    <div>
                        <label class="fl" for="lead-email">Work email *</label>
                        <input id="lead-email" class="input" type="email" name="email" value="{{ old('email') }}" required maxlength="160" autocomplete="email">
                    </div>
                </div>
                <div class="form-row cols-2">
                    <div>
                        <label class="fl" for="lead-phone">Phone / WhatsApp</label>
                        <input id="lead-phone" class="input" type="tel" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel" placeholder="+91">
                    </div>
                    <div>
                        <label class="fl" for="lead-company">Brand / company</label>
                        <input id="lead-company" class="input" name="company" value="{{ old('company') }}" maxlength="160" autocomplete="organization">
                    </div>
                </div>

                <div class="form-row cols-2">
                    <div>
                        <label class="fl" for="lead-interest">What would you like to discuss? *</label>
                        <select id="lead-interest" class="input" name="interest" required>
                            @php($interest = old('interest', $selectedInterest))
                            <option value="demo" @selected($interest === 'demo')>A QcomOS product demo</option>
                            <option value="adpilot" @selected($interest === 'adpilot')>AdPilot — Blinkit advertising</option>
                            <option value="salespilot" @selected($interest === 'salespilot')>SalesPilot — sales insights</option>
                            <option value="reconpilot" @selected($interest === 'reconpilot')>ReconPilot — settlement matching</option>
                            <option value="managed_service" @selected($interest === 'managed_service')>Managed reconciliation service</option>
                            <option value="pricing" @selected($interest === 'pricing')>Pricing and plans</option>
                            <option value="partnership" @selected($interest === 'partnership')>Agency / partnership</option>
                        </select>
                    </div>
                    <div>
                        <label class="fl" for="lead-revenue">Approx. monthly quick-commerce sales</label>
                        <select id="lead-revenue" class="input" name="monthly_revenue_range">
                            <option value="">Choose a range (optional)</option>
                            @foreach([
                                'under_10l' => 'Under ₹10 lakh',
                                '10l_50l' => '₹10–50 lakh',
                                '50l_2cr' => '₹50 lakh–₹2 crore',
                                '2cr_10cr' => '₹2–10 crore',
                                'over_10cr' => 'Over ₹10 crore',
                                'prefer_not_to_say' => 'Prefer not to say',
                            ] as $value => $label)
                                <option value="{{ $value }}" @selected(old('monthly_revenue_range') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <fieldset class="contact-platforms">
                    <legend>Where do you sell? <span>(select all that apply)</span></legend>
                    @php($selectedPlatforms = is_array(old('selling_platforms')) ? old('selling_platforms') : [])
                    @foreach(['blinkit' => 'Blinkit', 'zepto' => 'Zepto', 'instamart' => 'Swiggy Instamart', 'bigbasket' => 'BigBasket', 'other' => 'Other'] as $value => $label)
                        <label><input type="checkbox" name="selling_platforms[]" value="{{ $value }}" @checked(in_array($value, $selectedPlatforms, true))><span>{{ $label }}</span></label>
                    @endforeach
                </fieldset>

                <fieldset class="call-request-box">
                    <legend>Would you like to schedule a 30-minute call?</legend>
                    <label class="call-request-toggle">
                        <input type="checkbox" id="call-requested" name="call_requested" value="1" @checked(old('call_requested'))>
                        <span>Yes, please contact me to confirm a time</span>
                    </label>
                    <div class="form-row cols-2 call-preferences">
                        <div>
                            <label class="fl" for="call-date">Preferred date</label>
                            <input id="call-date" class="input" type="date" name="preferred_call_date" min="{{ now('Asia/Kolkata')->toDateString() }}" value="{{ old('preferred_call_date') }}">
                        </div>
                        <div>
                            <label class="fl" for="call-slot">Preferred time · India Standard Time</label>
                            <select id="call-slot" class="input" name="preferred_call_slot">
                                <option value="">Choose a time window</option>
                                @foreach(['10:00-12:00' => '10:00 am – 12:00 pm', '12:00-14:00' => '12:00 pm – 2:00 pm', '14:00-16:00' => '2:00 pm – 4:00 pm', '16:00-18:00' => '4:00 pm – 6:00 pm'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('preferred_call_slot') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <p class="contact-schedule-note">We’ll email you to confirm availability. Your request is not a confirmed booking until we reply.</p>
                </fieldset>

                <div class="form-row">
                    <div>
                        <label class="fl" for="lead-message">What should we know before we speak?</label>
                        <textarea id="lead-message" class="input" name="message" maxlength="2000" rows="4" placeholder="For example: your main platform, the challenge you’re trying to solve, or the settlement period you want reviewed.">{{ old('message') }}</textarea>
                    </div>
                </div>
                <button class="btn primary contact-submit" type="submit">Send enquiry &amp; request a call</button>
                <p class="contact-privacy-note">We’ll only use these details to respond to your enquiry.</p>
            </form>
        </div>
    </div>
</section>

<script>
(() => {
    const requestCall = document.getElementById('call-requested');
    const date = document.getElementById('call-date');
    const slot = document.getElementById('call-slot');
    const update = () => {
        date.required = requestCall.checked;
        slot.required = requestCall.checked;
    };
    requestCall.addEventListener('change', update);
    update();
})();
</script>
@endsection
