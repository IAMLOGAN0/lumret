<?php

declare(strict_types=1);

namespace App\Kernel\Logging;

use DateTimeInterface;
use Monolog\Formatter\NormalizerFormatter;
use Monolog\LogRecord;
use stdClass;

/**
 * One JSON object per line with stable top-level fields for log shipping:
 * timestamp, level, channel, message, request_id, tenant_id, context, extra.
 */
final class JsonLineFormatter extends NormalizerFormatter
{
    private const array PROMOTED = ['request_id', 'tenant_id'];

    public function __construct()
    {
        parent::__construct(DateTimeInterface::RFC3339_EXTENDED);
    }

    public function format(LogRecord $record): string
    {
        $extra = $record->extra;
        $line = [
            'timestamp' => $record->datetime->format(DateTimeInterface::RFC3339_EXTENDED),
            'level' => strtolower($record->level->getName()),
            'channel' => $record->channel,
            'message' => $record->message,
        ];

        foreach (self::PROMOTED as $key) {
            $line[$key] = $extra[$key] ?? null;
            unset($extra[$key]);
        }

        $line['context'] = $this->asObject($this->normalize($record->context));
        $line['extra'] = $this->asObject($this->normalize($extra));

        return $this->toJson($line, true)."\n";
    }

    /** Empty maps must serialise as {} (not []) so that every line has the same shape for log shippers. */
    private function asObject(mixed $value): mixed
    {
        return $value === [] ? new stdClass : $value;
    }
}
