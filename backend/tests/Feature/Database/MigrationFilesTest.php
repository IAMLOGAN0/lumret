<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Static rules for every migration file (docs/DATA_MODEL.md §1, docs/DEVELOPMENT_RULES.md §3).
 */
final class MigrationFilesTest extends TestCase
{
    /**
     * @return array<string, string> file name => contents
     */
    private function migrations(): array
    {
        $files = glob(database_path('migrations/*.php'));
        $this->assertNotFalse($files);
        $this->assertNotEmpty($files);

        $contents = [];
        foreach ($files as $file) {
            $text = file_get_contents($file);
            $this->assertIsString($text);
            $contents[basename($file)] = $text;
        }

        return $contents;
    }

    #[Test]
    public function file_names_are_timestamped_snake_case(): void
    {
        foreach (array_keys($this->migrations()) as $name) {
            $this->assertMatchesRegularExpression('/^\d{4}_\d{2}_\d{2}_\d{6}_[a-z0-9_]+\.php$/', $name);
        }
    }

    #[Test]
    public function every_migration_is_strict_anonymous_and_reversible(): void
    {
        foreach ($this->migrations() as $name => $text) {
            $this->assertStringContainsString('declare(strict_types=1);', $text, $name);
            $this->assertStringContainsString('return new class extends Migration', $text, $name);
            $this->assertMatchesRegularExpression('/public function up\(\): void/', $text, $name);
            $this->assertMatchesRegularExpression('/public function down\(\): void/', $text, $name);
        }
    }

    #[Test]
    public function migrations_do_not_use_unguarded_raw_sql(): void
    {
        foreach ($this->migrations() as $name => $text) {
            $this->assertDoesNotMatchRegularExpression('/DB::(raw|unprepared)\s*\(/', $text, $name);
            // Interpolated variables in SQL strings are forbidden; generated SQL goes through App\Kernel\Database\Ddl.
            $this->assertDoesNotMatchRegularExpression('/DB::statement\s*\(\s*"[^"]*\$/', $text, $name);
            $this->assertDoesNotMatchRegularExpression('/DB::statement\s*\([^;]*\.\s*\$/', $text, $name);
        }
    }

    #[Test]
    public function postgres_enum_types_are_not_used(): void
    {
        foreach ($this->migrations() as $name => $text) {
            $this->assertDoesNotMatchRegularExpression('/->enum\(|create\s+type\b/i', $text, $name);
        }
    }
}
