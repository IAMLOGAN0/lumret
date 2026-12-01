<?php

declare(strict_types=1);

namespace App\Kernel\Health\Checks;

use Illuminate\Redis\RedisManager;
use RuntimeException;
use Stringable;

final readonly class RedisCheck implements ReadinessCheck
{
    public function __construct(private RedisManager $redis) {}

    public function name(): string
    {
        return 'redis';
    }

    public function check(): void
    {
        $reply = $this->redis->connection()->command('ping');

        // phpredis returns true (or "+PONG" in some modes); predis returns a status object rendering "PONG".
        $ok = $reply === true || (is_string($reply) && str_contains(strtoupper($reply), 'PONG'))
            || ($reply instanceof Stringable && str_contains(strtoupper((string) $reply), 'PONG'));

        if (! $ok) {
            throw new RuntimeException('Unexpected Redis probe result.');
        }
    }
}
