@extends('layouts.verification')

@section('title', 'Email Successfully Verified')

@section('content')
<div class="icon success" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16.5 9"/></svg></div>
<h1>Email Successfully Verified!</h1>
<p>Your email address has been verified successfully. You can now access your U-Smart DSS account.</p>
<div class="actions"><a class="button" href="{{ route('home') }}#login">Go to Login</a></div>
@endsection
