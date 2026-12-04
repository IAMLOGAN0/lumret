<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Session\Session;

/**
 * Makes consecutive test requests behave like browser requests: the session cookie of the previous response is
 * sent again, and the guard forgets its cached user, so every request re-resolves the user from the session — as
 * a new PHP request would. Without this, "the next request ends the session" (F-006) could not be observed.
 */
trait CarriesSession
{
    protected function nextRequest(): static
    {
        $session = $this->app->make(Session::class);
        $session->save();
        $this->app->make(AuthFactory::class)->forgetGuards();
        $this->withCookie(config()->string('session.cookie'), $session->getId());

        return $this;
    }
}
