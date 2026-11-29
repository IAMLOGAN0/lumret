<?php

declare(strict_types=1);

namespace App\Kernel\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

/**
 * Removes personal data and secrets from log records before they are written (message, context and extra).
 * Values under sensitive keys are replaced entirely; strings are scanned for e-mail addresses, phone numbers,
 * IBANs and bearer tokens. Only strings are rewritten, so numeric ids (tenant_id) stay intact.
 */
final class RedactPersonalData implements ProcessorInterface
{
    public const string REDACTED = '[redacted]';

    private const string SENSITIVE_KEY = '/pass(word|wd)?|secret|token|authori[sz]ation|api[_-]?key|cookie|session|credential|private[_-]?key/i';

    /** @var array<string, string> pattern => replacement */
    private const array PATTERNS = [
        '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/' => '[email]',
        '/\bBearer\s+[A-Za-z0-9\-._~+\/]+=*/i' => 'Bearer [redacted]',
        '/\b[A-Z]{2}\d{2}(?:\s?[A-Z0-9]{4}){2,7}(?:\s?[A-Z0-9]{1,4})?\b/' => '[iban]',
        '/\+\d{1,3}(?:[\s\-]?\(?\d{1,4}\)?){2,5}\d/' => '[phone]',
        '/(?<![\w\-])\d{9,15}(?![\w\-])/' => '[phone]',
    ];

    private const int MAX_DEPTH = 8;

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->string($record->message),
            context: $this->array($record->context, 0),
            extra: $this->array($record->extra, 0),
        );
    }

    public function string(string $value): string
    {
        foreach (self::PATTERNS as $pattern => $replacement) {
            $value = (string) preg_replace($pattern, $replacement, $value);
        }

        return $value;
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function array(array $values, int $depth): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY, $key) === 1) {
                $result[$key] = self::REDACTED;

                continue;
            }
            $result[$key] = $this->value($value, $depth + 1);
        }

        return $result;
    }

    private function value(mixed $value, int $depth): mixed
    {
        if ($depth > self::MAX_DEPTH) {
            return self::REDACTED;
        }

        return match (true) {
            is_string($value) => $this->string($value),
            is_array($value) => $this->array($value, $depth),
            default => $value,
        };
    }
}
