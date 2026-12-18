<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Support\FoundationTestCase;

class PasswordResetTest extends FoundationTestCase
{
    public function test_forgot_password_sends_link_for_active_account_with_generic_response(): void
    {
        Notification::fake();

        $buyer = $this->createBuyer(['email' => 'reset@example.test']);

        $this->postJson('/api/forgot-password', ['email' => 'RESET@example.test'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'If an active account exists for that email, a password reset link has been sent.');

        Notification::assertSentTo($buyer, ResetPassword::class, function (ResetPassword $notification) use ($buyer) {
            $url = $notification->toMail($buyer)->actionUrl;

            return str_starts_with($url, 'http://localhost:5173/reset-password?token=')
                && str_contains($url, 'email=reset%40example.test');
        });
    }

    public function test_forgot_password_does_not_reveal_unknown_or_inactive_emails(): void
    {
        Notification::fake();

        $inactive = $this->createBuyer([
            'email' => 'inactive.reset@example.test',
            'is_active' => false,
            'deactivated_at' => now(),
        ]);

        foreach (['unknown@example.test', $inactive->email] as $email) {
            $this->postJson('/api/forgot-password', ['email' => $email])
                ->assertOk()
                ->assertJsonPath('message', 'If an active account exists for that email, a password reset link has been sent.');
        }

        Notification::assertNothingSent();
    }

    public function test_password_can_be_reset_with_a_valid_token_and_old_sessions_are_revoked(): void
    {
        Notification::fake();

        $buyer = $this->createBuyer([
            'email' => 'reset.valid@example.test',
            'password' => 'OldPass@12345',
        ]);
        $this->tokenFor($buyer);
        $token = Password::createToken($buyer);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'reset.valid@example.test',
            'password' => 'NewPass@12345',
            'password_confirmation' => 'NewPass@12345',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $buyer->refresh();
        $this->assertTrue(Hash::check('NewPass@12345', $buyer->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->postJson('/api/login', [
            'login' => 'reset.valid@example.test',
            'password' => 'OldPass@12345',
        ])->assertUnprocessable();

        $this->postJson('/api/login', [
            'login' => 'reset.valid@example.test',
            'password' => 'NewPass@12345',
        ])->assertOk();
    }

    public function test_password_reset_fails_with_invalid_token_or_weak_password(): void
    {
        $buyer = $this->createBuyer(['email' => 'reset.invalid@example.test']);

        $this->postJson('/api/reset-password', [
            'token' => 'invalid-token',
            'email' => $buyer->email,
            'password' => 'NewPass@12345',
            'password_confirmation' => 'NewPass@12345',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $validToken = Password::createToken($buyer);

        $this->postJson('/api/reset-password', [
            'token' => $validToken,
            'email' => $buyer->email,
            'password' => 'weak',
            'password_confirmation' => 'weak',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('Password@123', $buyer->fresh()->password));
    }
}
