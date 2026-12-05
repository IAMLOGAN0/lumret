<?php

declare(strict_types=1);

return [

    /*
    | Public runtime bundle (runtime/ → backend/public/runtime). Server-rendered public pages include its entry script.
    | Without a build the pages still work (progressive enhancement); only the enhancement is missing.
    */
    'runtime' => [
        'manifest' => env('LUMRET_RUNTIME_MANIFEST', public_path('runtime/.vite/manifest.json')),
        'entry' => 'src/main.ts',
        'base_url' => '/runtime/',
    ],

    /*
    | Staff sessions (PHASE-03 spec S5). Idle timeout = session.lifetime (30 min); a session also ends this many
    | minutes after sign-in, however active it is.
    */
    'sessions' => [
        'absolute_minutes' => 720,
    ],

];
