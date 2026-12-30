<?php

namespace Pkp\Core\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;
use Illuminate\Support\Facades\Auth;

/**
 * Laravel is content if a request comes from a page of this site. But the page may be from before somebody else signed
 * in, in another tab. What is sent from there would be done in the name of the wrong person, so the token of the page
 * has to be that of the session. Without anybody signed in it does not matter, e.g. for a login form left open.
 */
final class PreventRequestForgery extends Middleware
{
    protected function hasValidOrigin($request): bool
    {
        return parent::hasValidOrigin($request)
            && ($this->getTokenFromRequest($request) === null || $this->tokensMatch($request) || ! Auth::guard('web')->check());
    }
}
