<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->preparePassportKeys();
    }

    /**
     * Make sure Passport has throwaway encryption keys available during tests.
     */
    protected function preparePassportKeys(): void
    {
        $keyPath = storage_path('framework/testing/passport');

        if (! is_dir($keyPath)) {
            mkdir($keyPath, 0755, true);
        }

        Passport::loadKeysFrom($keyPath);

        if (! is_file($keyPath.'/oauth-private.key') || ! is_file($keyPath.'/oauth-public.key')) {
            Artisan::call('passport:keys', ['--force' => true]);
        }
    }

    /**
     * Create a personal access grant client for tests that issue real tokens.
     */
    protected function createPersonalAccessClient(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client');
    }
}
