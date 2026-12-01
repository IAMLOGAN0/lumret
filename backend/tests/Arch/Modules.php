<?php

declare(strict_types=1);

namespace Tests\Arch;

final class Modules
{
    public static function root(): string
    {
        return dirname(__DIR__, 2).'/app/Modules';
    }

    /**
     * Module folder names under app/Modules, sorted.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        $dirs = glob(self::root().'/*', GLOB_ONLYDIR) ?: [];
        $names = array_map(basename(...), $dirs);
        sort($names);

        return $names;
    }
}
