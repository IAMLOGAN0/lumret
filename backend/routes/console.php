<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Console commands and the schedule are registered here (scheduled tasks replace any HTTP-triggered cron).

// Monthly partitions created ahead, expired ones dropped (docs/DATA_MODEL.md §4). Idempotent; 02:15 UTC.
Schedule::command('lumret:partitions:maintain')->dailyAt('02:15')->timezone('UTC')->withoutOverlapping()->onOneServer();

// Nightly data-integrity check: schema rules, row-level security, data invariants (TESTING_STRATEGY §1).
Schedule::command('lumret:db:integrity')->dailyAt('03:00')->timezone('UTC')->withoutOverlapping()->onOneServer();
