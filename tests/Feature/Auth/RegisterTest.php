<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createPersonalAccessClient();
    }

    public function test_user_can_register(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'timezone' => 'Europe/London',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'full_name', 'email', 'timezone', 'created_at'],
                    'access_token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('data.user.full_name', 'Ada Lovelace')
            ->assertJsonPath('data.user.email', 'ada@example.com')
            ->assertJsonPath('data.user.timezone', 'Europe/London')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.access_token'));

        $user = User::query()->where('email', 'ada@example.com')->firstOrFail();

        $this->assertTrue(Hash::check('secret-password', $user->password));
        $this->assertDatabaseCount('oauth_access_tokens', 1);
    }

    public function test_timezone_defaults_to_utc(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user.timezone', 'UTC');

        $this->assertDatabaseHas('users', [
            'email' => 'ada@example.com',
            'timezone' => 'UTC',
        ]);
    }

    public function test_invalid_timezone_is_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'timezone' => 'Mars/Olympus_Mons',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('timezone');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_required_fields_are_validated(): void
    {
        $this->postJson('/api/v1/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'email', 'password']);
    }

    public function test_invalid_email_and_mismatched_password_are_rejected(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Ada Lovelace',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'ada@example.com']);

        $this->postJson('/api/v1/auth/register', [
            'full_name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('users', 1);
    }
}
