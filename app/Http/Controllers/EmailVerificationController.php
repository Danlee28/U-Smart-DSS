<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;

class EmailVerificationController extends Controller
{
    public function notice(Request $request)
    {
        abort_unless($request->user()?->role === 'student', 403);
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.success');
        }

        return response()->view('auth.verify-email');
    }

    public function resend(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->role === 'student', 403);

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('verification.success');
        }

        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('verification_error', 'We could not send the verification email. Please try again later or contact the university.');
        }

        return back()->with('status', 'verification-link-sent');
    }

    public function verify(Request $request, string $id, string $hash)
    {
        $user = User::find($id);
        $valid = $request->hasValidSignature()
            && $user
            && $user->role === 'student'
            && hash_equals(sha1($user->getEmailForVerification()), $hash);

        if (!$valid) {
            return response()->view('auth.verify-email-error', [
                'message' => 'This verification link is invalid or has expired. Sign in to your account to request a new link.',
                'canResend' => $request->user()?->id === $user?->id && $user?->role === 'student' && !$user->hasVerifiedEmail(),
            ], 403);
        }

        if (!$user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        $request->session()->put('email_verified_user_id', $user->id);
        return redirect()->route('verification.success');
    }

    public function success(Request $request)
    {
        $sessionUserId = $request->session()->pull('email_verified_user_id');
        abort_unless(
            ($request->user()?->role === 'student' && $request->user()->hasVerifiedEmail())
            || ($sessionUserId && User::whereKey($sessionUserId)->whereNotNull('email_verified_at')->exists()),
            404
        );

        return response()->view('auth.email-verified');
    }
}
