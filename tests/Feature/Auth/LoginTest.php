<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createPersonalAccessClient();
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'full_name', 'email', 'timezone', 'created_at'],
                    'access_token',
                    'token_type',
                ],
            ])
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.full_name', $user->full_name)
            ->assertJsonPath('data.user.email', 'ada@example.com')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonMissingPath('data.user.password');

        $this->assertNotEmpty($response->json('data.access_token'));
        $this->assertDatabaseCount('oauth_access_tokens', 1);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ada@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'Invalid credentials.',
                'errors' => [],
            ]);

        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }

    public function test_login_fails_with_unknown_email(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'nobody@example.com',
            'password' => 'secret-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'Invalid credentials.',
                'errors' => [],
            ]);

        $this->assertDatabaseCount('oauth_access_tokens', 0);
    }

    public function test_login_requires_valid_payload(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'not-an-email',
            'password' => 'secret-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_each_login_creates_a_new_access_token(): void
    {
        User::factory()->create([
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ]);

        $credentials = [
            'email' => 'ada@example.com',
            'password' => 'secret-password',
        ];

        $firstToken = $this->postJson('/api/v1/auth/login', $credentials)
            ->assertOk()
            ->json('data.access_token');

        $secondToken = $this->postJson('/api/v1/auth/login', $credentials)
            ->assertOk()
            ->json('data.access_token');

        $this->assertNotSame($firstToken, $secondToken);
        $this->assertDatabaseCount('oauth_access_tokens', 2);
    }
}
