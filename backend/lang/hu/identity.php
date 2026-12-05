<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'LUMRET-jelszó visszaállítása',
        'greeting' => 'Kedves :name!',
        'intro' => 'Kérést kaptunk LUMRET-fiókja jelszavának visszaállítására. Új jelszót ezen a hivatkozáson választhat:',
        'expiry' => 'A hivatkozás :minutes percig érvényes, és egyszer használható.',
        'ignore' => 'Ha nem Ön kérte, hagyja figyelmen kívül ezt az e-mailt; jelszava nem változik.',
    ],
];
