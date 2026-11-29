<?php

declare(strict_types=1);

/*
 * Architecture rules (docs/ARCHITECTURE.md §4, docs/DEVELOPMENT_RULES.md §3).
 * Module rules are generated for every folder in app/Modules, so they apply automatically to new modules.
 */

use Tests\Arch\Modules;

arch('every class declares strict types')
    ->expect('App')
    ->toUseStrictTypes();

arch('no debugging or process-terminating functions')
    ->expect(['dd', 'dump', 'var_dump', 'print_r', 'ray', 'die', 'exit', 'phpinfo', 'eval'])
    ->not->toBeUsed();

arch('env() is read only in config files')
    ->expect('App')
    ->not->toUse(['env']);

arch('the kernel does not depend on business modules')
    ->expect('App\Kernel')
    ->not->toUse('App\Modules');

arch('kernel controllers do not query the database directly')
    ->expect('App\Kernel\Health\HealthController')
    ->not->toUse(['Illuminate\Support\Facades\DB', 'Illuminate\Database']);

foreach (Modules::names() as $module) {
    $ns = "App\\Modules\\{$module}";

    arch("{$module}: domain is framework-independent")
        ->expect("{$ns}\\Domain")
        ->not->toUse(['Illuminate\Http', 'Illuminate\Support\Facades', 'Illuminate\Database', "{$ns}\\Http", "{$ns}\\Infrastructure"]);

    arch("{$module}: application layer does not depend on HTTP or infrastructure")
        ->expect("{$ns}\\Application")
        ->not->toUse(['Illuminate\Http', "{$ns}\\Http", "{$ns}\\Infrastructure"]);

    arch("{$module}: controllers do not use the DB facade")
        ->expect("{$ns}\\Http")
        ->not->toUse(['Illuminate\Support\Facades\DB']);

    foreach (Modules::names() as $other) {
        if ($other === $module) {
            continue;
        }

        arch("{$module}: uses {$other} only through its Application layer")
            ->expect($ns)
            ->not->toUse([
                "App\\Modules\\{$other}\\Domain",
                "App\\Modules\\{$other}\\Infrastructure",
                "App\\Modules\\{$other}\\Http",
            ]);
    }
}

test('module rules are generated for every module folder', function (): void {
    $folders = Modules::names();

    // Guards the generator itself: it must see exactly the module folders that exist on disk.
    $onDisk = array_values(array_filter(
        scandir(Modules::root()) ?: [],
        static fn (string $entry): bool => $entry[0] !== '.' && is_dir(Modules::root().'/'.$entry),
    ));
    sort($onDisk);

    expect($folders)->toBe($onDisk);
});
