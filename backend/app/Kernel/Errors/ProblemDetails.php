<?php

declare(strict_types=1);

namespace App\Kernel\Errors;

use Illuminate\Http\JsonResponse;

/**
 * RFC 9457 problem details. `type` is "about:blank" for plain HTTP errors or a LUMRET problem URN.
 * `instance` identifies the occurrence by request id (never by path or query, which may carry tokens).
 */
final readonly class ProblemDetails
{
    public const string CONTENT_TYPE = 'application/problem+json';

    public const string TYPE_BLANK = 'about:blank';

    public const string TYPE_VALIDATION = 'urn:lumret:problem:validation-failed';

    public const string TYPE_DEPENDENCY = 'urn:lumret:problem:dependency-unavailable';

    /**
     * @param  array<string, mixed>  $extensions  additional members (e.g. `errors`, `checks`)
     */
    public function __construct(
        public int $status,
        public string $title,
        public string $type = self::TYPE_BLANK,
        public ?string $detail = null,
        public ?string $requestId = null,
        public array $extensions = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $body = [
            'type' => $this->type,
            'title' => $this->title,
            'status' => $this->status,
        ];

        if ($this->detail !== null && $this->detail !== '') {
            $body['detail'] = $this->detail;
        }

        if ($this->requestId !== null) {
            $body['instance'] = 'urn:lumret:request:'.$this->requestId;
            $body['request_id'] = $this->requestId;
        }

        return [...$body, ...$this->extensions];
    }

    /**
     * @param  array<string, string>  $headers
     */
    public function toResponse(array $headers = []): JsonResponse
    {
        return new JsonResponse(
            $this->toArray(),
            $this->status,
            [...$headers, 'Content-Type' => self::CONTENT_TYPE],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }
}
