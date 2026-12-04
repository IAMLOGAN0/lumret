<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'Resetowanie hasła LUMRET',
        'greeting' => 'Dzień dobry, :name,',
        'intro' => 'Otrzymaliśmy prośbę o zresetowanie hasła do Twojego konta LUMRET. Nowe hasło ustawisz pod tym linkiem:',
        'expiry' => 'Link jest ważny przez :minutes minut i można go użyć jeden raz.',
        'ignore' => 'Jeśli to nie Ty, zignoruj tę wiadomość; Twoje hasło pozostanie bez zmian.',
    ],
];
