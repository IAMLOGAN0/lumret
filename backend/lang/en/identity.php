<?php

declare(strict_types=1);

// Identity e-mails (platform default templates, PHASE-03 spec S7). Non-English texts are drafts pending native review.
return [
    'reset_mail' => [
        'subject' => 'Reset your LUMRET password',
        'greeting' => 'Hello :name,',
        'intro' => 'We received a request to reset the password of your LUMRET account. Open this link to choose a new password:',
        'expiry' => 'The link is valid for :minutes minutes and can be used once.',
        'ignore' => 'If you did not ask for this, ignore this e-mail; your password stays unchanged.',
    ],
];
