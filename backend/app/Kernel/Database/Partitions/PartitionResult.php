<?php

declare(strict_types=1);

namespace App\Kernel\Database\Partitions;

final readonly class PartitionResult
{
    /**
     * @param  list<string>  $created
     * @param  list<string>  $dropped
     */
    private function __construct(
        public string $table,
        public array $created,
        public array $dropped,
        public ?string $error,
    ) {}

    /**
     * @param  list<string>  $created
     * @param  list<string>  $dropped
     */
    public static function ok(string $table, array $created, array $dropped): self
    {
        return new self($table, $created, $dropped, null);
    }

    public static function failed(string $table, string $error): self
    {
        return new self($table, [], [], $error);
    }

    public function hasFailed(): bool
    {
        return $this->error !== null;
    }
}
