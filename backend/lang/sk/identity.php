<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'Obnovenie hesla do systému LUMRET',
        'greeting' => 'Dobrý deň, :name,',
        'intro' => 'Dostali sme žiadosť o obnovenie hesla k vášmu účtu LUMRET. Nové heslo zvolíte na tomto odkaze:',
        'expiry' => 'Odkaz platí :minutes minút a dá sa použiť raz.',
        'ignore' => 'Ak ste o obnovenie nežiadali, tento e-mail ignorujte; vaše heslo zostane nezmenené.',
    ],
];
