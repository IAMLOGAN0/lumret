<?php

declare(strict_types=1);

/*
 * Pest bootstrap. Class-based PHPUnit tests (Unit, Feature) run unchanged; Pest-style tests in Feature and Arch
 * use the application test case.
 */

pest()->extend(Tests\TestCase::class)->in('Feature');
