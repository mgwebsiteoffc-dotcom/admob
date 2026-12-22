@extends('layouts.superadmin')

@section('title', 'New client')
@section('crumb', 'Onboard an organization')

@section('content')
<div class="card" style="max-width:720px">
    <div class="card-head"><h2>Client onboarding</h2><span class="sub">Creates org + workspace + owner + trial subscription in one transaction</span></div>
    <div class="card-body">
        <form method="POST" action="{{ route('superadmin.clients.store') }}">
            @csrf
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Owner name</label>
                    <input class="input" name="name" value="{{ old('name') }}" required maxlength="120">
                </div>
                <div>
                    <label class="fl">Owner email</label>
                    <input class="input" type="email" name="email" value="{{ old('email') }}" required>
                </div>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Company</label>
                    <input class="input" name="company" value="{{ old('company') }}" required maxlength="160">
                </div>
                <div>
                    <label class="fl">Brand name</label>
                    <input class="input" name="brand_name" value="{{ old('brand_name') }}" maxlength="160" placeholder="Defaults to company">
                </div>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Phone</label>
                    <input class="input" name="phone" value="{{ old('phone') }}" maxlength="30">
                </div>
                <div>
                    <label class="fl">GSTIN</label>
                    <input class="input" name="gstin" value="{{ old('gstin') }}" maxlength="20">
                </div>
            </div>
            <div class="form-row cols-2">
                <div>
                    <label class="fl">Plan</label>
                    <select class="input" name="plan_code" required>
                        @foreach($plans as $code => $plan)
                            <option value="{{ $code }}" @selected(old('plan_code') === $code)>{{ $plan['name'] }} — ₹{{ number_format($plan['price']) }}/mo</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="fl">Owner password</label>
                    <input class="input" type="password" name="password" required autocomplete="new-password">
                    <div class="form-hint">Min 10 chars, mixed case + number.</div>
                </div>
            </div>
            <div class="btn-row">
                <button class="btn primary" type="submit">Create client</button>
                <a class="btn" href="{{ route('superadmin.clients.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
