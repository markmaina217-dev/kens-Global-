<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_registration_returns_a_token_and_user(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Test Candidate',
            'email' => 'candidate@example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'role' => 'candidate',
        ]);

        $response->assertCreated()->assertJsonPath('user.email', 'candidate@example.test');
        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'candidate@example.test']);
        $this->assertAuthenticatedAs(User::findOrFail($response->json('user.id')));
    }

    public function test_login_returns_a_token_and_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'candidate@example.test',
            'password' => Hash::make('secret123'),
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'candidate@example.test',
            'password' => 'secret123',
        ]);
        $login->assertOk()->assertJsonPath('user.email', 'candidate@example.test')->assertJsonStructure(['token']);
        $this->assertAuthenticatedAs(User::where('email', 'candidate@example.test')->firstOrFail());

        $this->postJson('/api/login', [
            'email' => 'candidate@example.test',
            'password' => 'incorrect',
        ])->assertUnauthorized()->assertJsonPath('message', 'Invalid email or password');
    }

    public function test_bearer_token_authenticates_user_and_logout_revokes_it(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
        $this->withToken($token)->postJson('/api/logout')->assertOk()
            ->assertJsonPath('message', 'Logged out successfully');
        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', explode('|', $token, 2)[1]),
        ]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_password_reset_link_and_reset_password_work(): void
    {
        $user = User::factory()->create(['email' => 'candidate@example.test']);

        $this->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertOk()->assertJsonPath('message', 'If an account exists for that email address, we have sent a password reset link.');

        $token = Password::createToken($user);
        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSecret123!Secure',
            'password_confirmation' => 'NewSecret123!Secure',
        ])->assertOk()->assertJsonPath('message', 'Password reset successful');

        $this->assertTrue(Hash::check('NewSecret123!Secure', $user->fresh()->password));
    }
}
