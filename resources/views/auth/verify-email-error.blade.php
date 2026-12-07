@extends('layouts.verification')

@section('title', 'Verification Link Error')

@section('content')
<div class="icon error" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v6m0 4h.01"/></svg></div>
<h1>Verification Link Unavailable</h1>
<p>{{ $message }}</p>
<div class="actions">
    @if($canResend)
        <form method="post" action="{{ route('verification.send') }}">@csrf<button class="button" type="submit">Resend Verification Email</button></form>
    @endif
    <a class="button secondary" href="{{ route('home') }}">Back to Login</a>
</div>
@endsection
