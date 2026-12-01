<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Case-insensitive keys (e-mail, slugs, codes) use `citext` (docs/DATA_MODEL.md §1). `citext` is a trusted
 * extension, so the schema owner can enable it without superuser rights.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('create extension if not exists citext');
    }

    public function down(): void
    {
        DB::statement('drop extension if exists citext');
    }
};
