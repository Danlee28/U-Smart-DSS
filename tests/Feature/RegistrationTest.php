<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function validRegistration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'privacy' => '1',
        ], $overrides);
    }

    public function test_registration_persists_student_and_applicant(): void
    {
        Mail::fake();

        $response = $this->post(route('register'), $this->validRegistration());

        $response->assertRedirect('/dashboard?step=1');
        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotSame('password123', $user->password);
        $this->assertNotNull($user->privacy_accepted_at);
        $this->assertDatabaseHas('applicants', ['user_id' => $user->id]);
    }

    public function test_duplicate_email_is_reported_in_registration_panel(): void
    {
        User::factory()->create(['email' => 'student@example.com']);

        $response = $this->from('/')->post(route('register'), $this->validRegistration());

        $response->assertRedirect('/');
        $response->assertSessionHasErrorsIn('registration', 'email');
        $this->get('/')->assertSee('register-panel open', false)
            ->assertSee('The email has already been taken.');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('applicants', 0);
    }

    public function test_invalid_registration_does_not_insert_a_user(): void
    {
        $response = $this->from('/')->post(route('register'), $this->validRegistration([
            'email' => 'not-an-email',
            'password_confirmation' => 'different-password',
            'privacy' => null,
        ]));

        $response->assertRedirect('/');
        $response->assertSessionHasErrorsIn('registration', ['email', 'password', 'privacy']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_applicant_insert_failure_rolls_back_user_creation(): void
    {
        Mail::fake();
        Event::listen('eloquent.creating: '.Applicant::class, function (): void {
            throw new QueryException('sqlite', 'insert into applicants', [], new \PDOException('simulated insert failure'));
        });

        $response = $this->from('/')->post(route('register'), $this->validRegistration());

        $response->assertRedirect('/');
        $response->assertSessionHasErrorsIn('registration', 'email');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('applicants', 0);
    }
}
