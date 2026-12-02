@extends('layouts.guest')

@section('title', 'Sign in')
@section('subtitle', 'Sign in to your growth workspace.')

@section('content')
<form method="POST" action="{{ route('login.attempt') }}">
    @csrf
    <div class="form-row">
        <div>
            <label class="fl" for="email">Work email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        </div>
    </div>
    <div class="form-row">
        <div>
            <label class="fl" for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
    </div>
    <div class="form-row" style="display:flex;justify-content:space-between;align-items:center">
        <label class="checkbox"><input type="checkbox" name="remember" value="1"> Remember me</label>
    </div>
    <button class="btn primary" type="submit" style="width:100%;justify-content:center;padding:11px">Sign in</button>
</form>
<div class="auth-alt">New to QcomOS? <a href="{{ route('register') }}">Start a 14-day trial</a></div>
@endsection
