<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Auth\PasswordConfirmation;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * For the administration of the site and for API tokens: a browser that somebody
 * left open is not enough. The answer 423 asks the client for the password, see
 * PasswordConfirmationController. Every request here renews the confirmation.
 */
final readonly class ConfirmedPassword
{
    public function __construct(private PasswordConfirmation $confirmation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->confirmation->isValid()) {
            throw new HttpException(423, __('user.confirmAccess.required'));
        }

        $this->confirmation->renew();

        return $next($request);
    }
}
