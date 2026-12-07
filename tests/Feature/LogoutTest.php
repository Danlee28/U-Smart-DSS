<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_expired_logout_session_returns_to_sign_in(): void
    {
        $user = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'password' => 'password',
            'role' => 'student',
        ]);
        $this->actingAs($user);

        $request = Request::create('/logout', 'POST');
        $request->setLaravelSession(app('session')->driver());
        $response = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)
            ->render($request, new TokenMismatchException('CSRF token mismatch.'));

        $this->assertSame(url('/'), $response->headers->get('Location'));
        $this->assertGuest();
        $this->get('/')
            ->assertOk()
            ->assertSee('Sign in');
    }

    public function test_successful_logout_returns_to_sign_in(): void
    {
        $user = User::create([
            'name' => 'Student',
            'email' => 'student@example.test',
            'password' => 'password',
            'role' => 'student',
        ]);

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/')
            ->assertSessionHas('success', 'You have logged out.');

        $this->assertGuest();
    }
}
