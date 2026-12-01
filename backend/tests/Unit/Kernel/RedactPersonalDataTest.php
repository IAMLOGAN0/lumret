<?php

declare(strict_types=1);

namespace Tests\Unit\Kernel;

use App\Kernel\Logging\RedactPersonalData;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RedactPersonalDataTest extends TestCase
{
    /**
     * @param  array<array-key, mixed>  $context
     * @param  array<array-key, mixed>  $extra
     */
    private function process(string $message, array $context = [], array $extra = []): LogRecord
    {
        $record = new LogRecord(new DateTimeImmutable, 'test', Level::Info, $message, $context, $extra);

        return (new RedactPersonalData)($record);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function personalData(): iterable
    {
        yield 'e-mail' => ['Invitation sent to jana.novak+survey@example.com today', 'Invitation sent to [email] today'];
        yield 'international phone' => ['SMS to +420 601 234 567 failed', 'SMS to [phone] failed'];
        yield 'phone with dashes' => ['call +49-151-2345-6789', 'call [phone]'];
        yield 'plain digit phone' => ['number 601234567 rejected', 'number [phone] rejected'];
        yield 'IBAN spaced' => ['refund to CZ65 0800 0000 1920 0014 5399', 'refund to [iban]'];
        yield 'IBAN compact' => ['refund to DE89370400440532013000', 'refund to [iban]'];
        yield 'bearer token' => ['header Bearer eyJhbGciOi.abc-DEF_123', 'header Bearer [redacted]'];
    }

    #[Test]
    #[DataProvider('personalData')]
    public function personal_data_in_messages_is_replaced(string $message, string $expected): void
    {
        $this->assertSame($expected, $this->process($message)->message);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function harmlessValues(): iterable
    {
        yield 'ulid request id' => ['request 01KB2Z8Y3Q7M4V6N1T0R5X9C2D done'];
        yield 'date and time' => ['run at 2026-11-29 13:51:13'];
        yield 'short number' => ['imported 12345 rows'];
        yield 'version' => ['laravel 13.44.1'];
        yield 'route template' => ['GET health/ready'];
    }

    #[Test]
    #[DataProvider('harmlessValues')]
    public function harmless_values_are_kept(string $message): void
    {
        $this->assertSame($message, $this->process($message)->message);
    }

    #[Test]
    public function sensitive_keys_are_redacted_at_any_depth_and_strings_are_scanned(): void
    {
        $record = $this->process('x', [
            'password' => 'hunter2',
            'api_key' => 'abc',
            'nested' => ['Authorization' => 'Basic Zm9v', 'note' => 'mail me at a@b.cz', 'count' => 3],
            'list' => ['ok', 'x@y.org'],
        ], ['request_id' => '01KB2Z8Y3Q7M4V6N1T0R5X9C2D', 'tenant_id' => 1234567890]);

        $this->assertSame([
            'password' => '[redacted]',
            'api_key' => '[redacted]',
            'nested' => ['Authorization' => '[redacted]', 'note' => 'mail me at [email]', 'count' => 3],
            'list' => ['ok', '[email]'],
        ], $record->context);
        // Numeric ids are not strings and stay intact; request ids are not personal data.
        $this->assertSame(['request_id' => '01KB2Z8Y3Q7M4V6N1T0R5X9C2D', 'tenant_id' => 1234567890], $record->extra);
    }

    #[Test]
    public function excessive_nesting_is_cut_off(): void
    {
        $deep = ['v' => 'x'];
        for ($i = 0; $i < 12; $i++) {
            $deep = ['n' => $deep];
        }

        $encoded = (string) json_encode($this->process('x', $deep)->context);

        $this->assertStringContainsString('[redacted]', $encoded);
        $this->assertStringNotContainsString('"v":"x"', $encoded);
    }
}
