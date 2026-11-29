<?php

declare(strict_types=1);

namespace App\Kernel\Health\Checks;

use Illuminate\Database\DatabaseManager;
use RuntimeException;

final readonly class DatabaseCheck implements ReadinessCheck
{
    public function __construct(private DatabaseManager $db) {}

    public function name(): string
    {
        return 'database';
    }

    public function check(): void
    {
        $value = $this->db->connection()->scalar('select 1');

        if ($value !== 1 && $value !== '1') {
            throw new RuntimeException('Unexpected database probe result.');
        }
    }
}
