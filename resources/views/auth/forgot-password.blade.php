@extends('layouts.verification')
@section('title', 'Forgot Password')
@section('content')
<h1>Reset Your Password</h1>
<p>Enter your account email address. If it matches an account, we will send a password reset link.</p>
@if(session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('password.email') }}">@csrf
    <label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
    <div class="actions"><button class="button" type="submit">Send reset link</button><a class="button secondary" href="{{ route('home') }}">Back to sign in</a></div>
</form>
@endsection
