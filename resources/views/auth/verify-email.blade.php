@extends('layouts.verification')

@section('title', 'Verify Your Email Address')

@section('content')
<div class="icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/><path d="M16 3v4m-2-2h4"/></svg></div>
<h1>Verify Your Email Address</h1>
<p>We have sent a verification link to your registered email address. Please check your inbox and verify your account to continue.</p>
<span class="email">{{ Auth::user()->email }}</span>
@if(session('status') === 'verification-link-sent')<div class="notice" role="status">A fresh verification link has been sent to your email.</div>@endif
@if(session('verification_error'))<div class="notice error" role="alert">{{ session('verification_error') }}</div>@endif
<div class="actions">
    <form method="post" action="{{ route('verification.send') }}">@csrf<button class="button" type="submit">Resend Verification Email</button></form>
    <form method="post" action="{{ route('logout') }}">@csrf<button class="button secondary" type="submit">Back to Login</button></form>
</div>
<p class="fine">If you do not see the email, check your spam or junk folder.</p>
@endsection
