<?php

namespace App\Http\Controllers;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function requestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:190']]);

        $mailerName = (string) config('mail.default');
        $mailer = (array) config('mail.mailers.'.$mailerName, []);
        $transport = $mailer['transport'] ?? null;
        $nonDelivery = in_array($transport, ['log', 'array', 'null'], true)
            || ($transport === 'failover' && collect($mailer['mailers'] ?? [])->contains(fn ($name) => in_array(config('mail.mailers.'.$name.'.transport'), ['log', 'array', 'null'], true)));
        if ($nonDelivery) {
            Log::warning('Password reset email was not sent because the configured mail transport does not deliver externally.', ['mailer' => $mailerName, 'transport' => $transport]);
            return back()->with('status', 'If an account matches that address, email delivery is not configured yet. Contact the university for help.');
        }

        try {
            $status = Password::sendResetLink($request->only('email'));
        } catch (\Throwable $exception) {
            Log::warning('Password reset email could not be sent.', [
                'exception' => get_class($exception),
                'error_code' => $exception->getCode(),
            ]);

            return back()->with('status', 'If an account matches and email delivery is configured, a password reset link will be sent.');
        }

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', 'If an account matches and email delivery is configured, a password reset link will be sent.');
        }

        Log::notice('Password reset link was not sent.', ['broker_status' => $status]);
        return back()->with('status', 'If an account matches and email delivery is configured, a password reset link will be sent.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset($data, function ($user, string $password): void {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This password reset link is invalid or expired. Request a new link.']);
        }

        return redirect()->route('home')->with('success', 'Your password has been reset. You can now sign in.');
    }
}
