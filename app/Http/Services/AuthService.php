<?php

namespace App\Http\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register a new user and issue an access token.
     *
     * @param array<string, mixed> $data
     * @return array{user: User, access_token: string}
     */
    public function register(array $data): array
    {
        $user = User::create([
            'full_name' => (string) $data['full_name'],
            'email' => (string) $data['email'],
            'password' => (string) $data['password'],
            'timezone' => (string) ($data['timezone'] ?? 'UTC'),
        ]);

        return $this->issueToken($user);
    }

    /**
     * Authenticate an existing user and issue an access token.
     *
     * @param array<string, mixed> $credentials
     * @return array{user: User, access_token: string}|null
     */
    public function login(array $credentials): ?array
    {
        $email = (string) ($credentials['email'] ?? '');
        $password = (string) ($credentials['password'] ?? '');

        $user = User::query()->where('email', $email)->first();

        if (! $user instanceof User || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $this->issueToken($user);
    }

    /**
     * Issue a new access token for the given user.
     *
     * @return array{user: User, access_token: string}
     */
    private function issueToken(User $user): array
    {
        return [
            'user' => $user,
            'access_token' => (string) $user->createToken('auth-token')->accessToken,
        ];
    }
}
