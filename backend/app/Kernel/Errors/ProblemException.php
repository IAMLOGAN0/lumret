<?php

declare(strict_types=1);

namespace App\Kernel\Errors;

use RuntimeException;

/**
 * An application error with a stable RFC 9457 problem type, raised by module services and rendered by
 * ProblemRenderer. Messages are written for API clients and never contain personal data.
 */
abstract class ProblemException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extensions
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $detail = null,
        public readonly array $extensions = [],
        public readonly array $headers = [],
    ) {
        parent::__construct($title);
    }
}
