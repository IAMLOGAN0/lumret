<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A fresh random key per test: no fixed key material in the repository.
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    }
}
