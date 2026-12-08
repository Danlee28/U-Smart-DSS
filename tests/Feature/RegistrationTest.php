<?php

namespace Tests\Feature;

use App\Mail\StudentAccountCreated;
use App\Models\Applicant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp', 'mail.registration_notification_address' => null]);
    }

    private function validRegistration(array $overrides = []): array
    {
        return array_merge(['name' => 'Test Student', 'email' => 'student@example.com', 'password' => 'password123', 'password_confirmation' => 'password123', 'privacy' => '1'], $overrides);
    }

    public function test_registration_persists_linked_user_and_applicant_and_sends_account_notification(): void
    {
        Mail::fake();
        Log::spy();

        $response = $this->post(route('register'), $this->validRegistration());

        $response->assertRedirect('/dashboard?step=1');
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotSame('password123', $user->password);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('applicants', ['user_id' => $user->id, 'status' => 'Application started']);
        $this->assertSame($user->id, $user->applicant->user_id);
        Mail::assertSent(StudentAccountCreated::class, fn (StudentAccountCreated $mail) => $mail->hasTo($user->email) && $mail->studentName === 'Test Student');
        Log::shouldHaveReceived('info')->with('Student registration records persisted.', Mockery::on(
            fn (array $context) => $context['user_id'] === $user->id && $context['applicant_id'] === $user->applicant->id && isset($context['connection'], $context['driver'], $context['database'])
        ));
    }

    public function test_database_failure_rolls_back_both_records_and_does_not_authenticate(): void
    {
        Mail::fake();
        Event::listen('eloquent.creating: '.Applicant::class, function (): void {
            throw new QueryException('sqlite', 'insert into applicants', [], new \PDOException('simulated insert failure'));
        });

        $this->from('/')->post(route('register'), $this->validRegistration())
            ->assertRedirect('/')->assertSessionHasErrorsIn('registration', 'email');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('applicants', 0);
        $this->assertGuest();
        Mail::assertNothingOutgoing();
    }

    public function test_duplicate_email_is_reported_without_creating_an_applicant(): void
    {
        User::factory()->create(['email' => 'student@example.com']);
        $this->from('/')->post(route('register'), $this->validRegistration())
            ->assertRedirect('/')->assertSessionHasErrorsIn('registration', 'email');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_invalid_registration_does_not_insert_a_user(): void
    {
        $this->from('/')->post(route('register'), $this->validRegistration(['email' => 'not-an-email', 'password_confirmation' => 'different', 'privacy' => null]))
            ->assertRedirect('/')->assertSessionHasErrorsIn('registration', ['email', 'password', 'privacy']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_notification_failure_does_not_rollback_account(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->once()->with('student@example.com')->andThrow(new \RuntimeException('private transport detail'));
        $this->post(route('register'), $this->validRegistration())
            ->assertRedirect('/dashboard?step=1')
            ->assertSessionHas('success', 'Your account was created, but the notification email could not be sent. Please contact the university.');
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertTrue($user->applicant()->exists());
        Log::shouldHaveReceived('warning')->with('Registration notification email could not be sent.', Mockery::on(
            fn (array $context) => $context['user_id'] === $user->id && $context['exception'] === \RuntimeException::class && !array_key_exists('message', $context)
        ));
    }

    public function test_non_delivery_mailer_does_not_claim_to_send_notification_email(): void
    {
        config(['mail.default' => 'log']);
        Mail::fake();
        $this->post(route('register'), $this->validRegistration())
            ->assertSessionHas('success', 'Your account was created, but the notification email could not be sent. Please contact the university.');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('applicants', 1);
        Mail::assertNothingOutgoing();
    }
}
