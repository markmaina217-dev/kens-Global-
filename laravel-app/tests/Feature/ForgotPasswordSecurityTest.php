<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use App\Notifications\QueuedPasswordResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ForgotPasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('b', 32))]);
        Notification::fake();
    }

    public function test_existing_and_missing_emails_receive_the_same_generic_response(): void
    {
        $user = User::factory()->create(['email' => 'known@example.test']);
        $expected = 'If an account exists for that email address, we have sent a password reset link.';

        $existing = $this->postJson('/api/forgot-password', ['email' => $user->email]);
        $missing = $this->postJson('/api/forgot-password', ['email' => 'missing@example.test']);

        $existing->assertOk()->assertExactJson(['message' => $expected]);
        $missing->assertOk()->assertExactJson(['message' => $expected]);
        Notification::assertSentTo($user, QueuedPasswordResetNotification::class);
    }

    public function test_blade_forgot_password_form_uses_the_same_generic_flash_response(): void
    {
        $user = User::factory()->create(['email' => 'blade@example.test']);
        $expected = 'If an account exists for that email address, we have sent a password reset link.';

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.test']);

        $known->assertRedirect('/forgot-password')->assertSessionHas('status', $expected);
        $unknown->assertRedirect('/forgot-password')->assertSessionHas('status', $expected);
    }

    public function test_reset_email_contains_a_named_blade_route_token_and_email(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.test']);

        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, QueuedPasswordResetNotification::class, function ($notification, array $channels) use ($user): bool {
            $this->assertContains('mail', $channels);
            $url = $notification->toMail($user)->actionUrl;
            $this->assertStringContainsString('/reset-password/'.$notification->token, $url);
            $this->assertStringContainsString('email=', $url);

            return true;
        });

        $token = Password::createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()->assertViewIs('auth.reset-password')
            ->assertViewHas('token', $token)->assertViewHas('email', $user->email);
    }

    public function test_successful_reset_revokes_tokens_and_sessions_and_sends_security_alert(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create(['email' => 'secure@example.test']);
        $token = Password::createToken($user);
        $personalAccessToken = $user->createToken('existing-session');
        DB::table('sessions')->insert([
            'id' => 'existing-user-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => base64_encode(serialize([])),
            'last_activity' => now()->timestamp,
        ]);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SecureNewPassword123!',
            'password_confirmation' => 'SecureNewPassword123!',
        ])->assertOk()->assertJsonPath('message', 'Password reset successful');

        $this->assertTrue(Hash::check('SecureNewPassword123!', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $personalAccessToken->accessToken->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'existing-user-session']);
        Notification::assertSentTo($user, PasswordChangedNotification::class);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SecureNewPassword123!',
            'password_confirmation' => 'SecureNewPassword123!',
        ])->assertStatus(400);
    }

    public function test_expired_and_tampered_reset_tokens_are_rejected(): void
    {
        $user = User::factory()->create(['email' => 'expired@example.test']);
        $expiredToken = Password::createToken($user);
        DB::table('password_reset_tokens')->where('email', $user->email)
            ->update(['created_at' => now()->subMinutes(31)]);

        $expired = $this->postJson('/api/reset-password', [
            'token' => $expiredToken,
            'email' => $user->email,
            'password' => 'SecureNewPassword123!',
            'password_confirmation' => 'SecureNewPassword123!',
        ]);
        $expired->assertStatus(400);

        $this->postJson('/api/reset-password', [
            'token' => 'tampered-token-value',
            'email' => $user->email,
            'password' => 'SecureNewPassword123!',
            'password_confirmation' => 'SecureNewPassword123!',
        ])->assertStatus(400);
    }

    public function test_throttled_requests_keep_the_same_generic_response(): void
    {
        $expected = ['message' => 'If an account exists for that email address, we have sent a password reset link.'];

        for ($attempt = 0; $attempt < 7; $attempt++) {
            $this->postJson('/api/forgot-password', ['email' => 'target@example.test'])
                ->assertOk()->assertExactJson($expected);
        }
    }
}
