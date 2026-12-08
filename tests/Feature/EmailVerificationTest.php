<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_student_and_sends_verification_notification(): void
    {
        Notification::fake();
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'privacy' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('applicants', ['user_id' => $user->id]);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/dashboard')->assertRedirect(route('verification.notice'));
    }

    public function test_resend_sends_a_fresh_verification_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'student', 'email_verified_at' => null]);

        $this->actingAs($user)->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_signed_link_verifies_student_email_and_shows_success_page(): void
    {
        $user = User::factory()->create(['role' => 'student', 'email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)->assertRedirect(route('verification.success'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('verification.success'))->assertOk()->assertSee('Email Successfully Verified!');
    }

    public function test_invalid_or_expired_signature_does_not_verify_student(): void
    {
        $user = User::factory()->create(['role' => 'student', 'email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->subMinute(), [
            'id' => $user->id,
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)->assertForbidden()->assertSee('Verification Link Unavailable');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_staff_accounts_do_not_need_student_email_verification(): void
    {
        $staff = User::factory()->create(['role' => 'admin', 'email_verified_at' => null]);

        $this->actingAs($staff)->get('/dashboard')->assertOk();
    }
}
