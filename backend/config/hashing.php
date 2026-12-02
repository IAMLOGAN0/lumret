<?php

declare(strict_types=1);

// Passwords are hashed with argon2id (PHASE-03 spec S1). Costs follow OWASP guidance; tests lower them via
// phpunit.xml only to keep the suite fast.
return [
    'driver' => 'argon2id',

    'argon' => [
        'memory' => (int) env('ARGON_MEMORY', 65536),
        'threads' => (int) env('ARGON_THREADS', 1),
        'time' => (int) env('ARGON_TIME', 4),
        'verify' => true,
    ],

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => true,
        'limit' => null,
    ],

    'rehash_on_login' => true,
];
