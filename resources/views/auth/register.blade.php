@extends('layouts.guest')

@section('title', 'Create account')
@section('subtitle', 'Start your 14-day trial — Blinkit-first, more platforms soon.')

@section('content')
<form method="POST" action="{{ route('register.store') }}">
    @csrf
    <div class="form-row cols-2">
        <div>
            <label class="fl" for="name">Your name</label>
            <input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
        </div>
        <div>
            <label class="fl" for="email">Work email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
    </div>
    <div class="form-row cols-2">
        <div>
            <label class="fl" for="company">Company</label>
            <input class="input" id="company" name="company" value="{{ old('company') }}" required>
        </div>
        <div>
            <label class="fl" for="brand_name">Brand name</label>
            <input class="input" id="brand_name" name="brand_name" value="{{ old('brand_name') }}" placeholder="Defaults to company">
        </div>
    </div>
    <div class="form-row cols-2">
        <div>
            <label class="fl" for="phone">Phone</label>
            <input class="input" id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel">
        </div>
        <div>
            <label class="fl" for="gstin">GSTIN <span style="color:var(--faint)">(optional)</span></label>
            <input class="input" id="gstin" name="gstin" value="{{ old('gstin') }}" maxlength="15" placeholder="22AAAAA0000A1Z5">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label class="fl" for="plan_code">Plan</label>
            <select class="input" id="plan_code" name="plan_code">
                @foreach($plans as $code => $plan)
                    <option value="{{ $code }}" @selected(old('plan_code', 'growth') === $code)>
                        {{ $plan['name'] }} — ₹{{ number_format($plan['price']) }}/mo
                    </option>
                @endforeach
            </select>
            <div class="form-hint">You can change plans any time. Trial is free for 14 days.</div>
        </div>
    </div>
    <div class="form-row cols-2">
        <div>
            <label class="fl" for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
            <div class="form-hint">Min 10 chars, mixed case, with a number.</div>
        </div>
        <div>
            <label class="fl" for="password_confirmation">Confirm password</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
    <div class="form-row">
        <label class="checkbox"><input type="checkbox" name="terms" value="1" required> I agree to the Terms of Service and Privacy Policy</label>
    </div>
    <button class="btn primary" type="submit" style="width:100%;justify-content:center;padding:11px">Create workspace</button>
</form>
<div class="auth-alt">Already have an account? <a href="{{ route('login') }}">Sign in</a></div>
@endsection
