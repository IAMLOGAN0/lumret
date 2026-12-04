<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'Ihr LUMRET-Passwort zurücksetzen',
        'greeting' => 'Hallo :name,',
        'intro' => 'wir haben eine Anfrage erhalten, das Passwort Ihres LUMRET-Kontos zurückzusetzen. Über diesen Link wählen Sie ein neues Passwort:',
        'expiry' => 'Der Link ist :minutes Minuten gültig und kann einmal verwendet werden.',
        'ignore' => 'Wenn Sie dies nicht angefordert haben, ignorieren Sie diese E-Mail; Ihr Passwort bleibt unverändert.',
    ],
];
