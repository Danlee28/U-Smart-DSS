@extends('layouts.verification')
@section('title', 'Choose a New Password')
@section('content')
<h1>Choose a New Password</h1>
@if($errors->any())<div class="notice error" role="alert">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('password.update') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">Email address</label><input id="email" type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
    <label for="password">New password</label><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password">
    <label for="password_confirmation">Confirm new password</label><input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
    <div class="actions"><button class="button" type="submit">Reset password</button></div>
</form>
@endsection
