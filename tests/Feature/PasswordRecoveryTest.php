<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp']);
    }

    public function test_password_reset_link_is_sent_for_an_existing_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_changes_password_and_invalidates_old_remember_token(): void
    {
        $user = User::factory()->create(['password' => 'old-password', 'remember_token' => 'old-token']);
        $token = Password::createToken($user);
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'new-password123', 'password_confirmation' => 'new-password123',
        ])->assertRedirect(route('home'));

        $this->assertTrue(password_verify('new-password123', $user->fresh()->password));
        $this->assertNotSame('old-token', $user->fresh()->remember_token);
    }
}
