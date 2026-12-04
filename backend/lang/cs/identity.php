<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'Obnovení hesla do systému LUMRET',
        'greeting' => 'Dobrý den, :name,',
        'intro' => 'Obdrželi jsme žádost o obnovení hesla k vašemu účtu LUMRET. Nové heslo zvolíte na tomto odkazu:',
        'expiry' => 'Odkaz platí :minutes minut a lze jej použít jednou.',
        'ignore' => 'Pokud jste o obnovení nežádali, tento e-mail ignorujte; vaše heslo zůstane beze změny.',
    ],
];
