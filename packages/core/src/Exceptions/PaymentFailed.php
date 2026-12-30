<?php

namespace Pkp\Core\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/** The provider of a payment method does not answer, or refuses. The user can try again; the cause is for the log. */
final class PaymentFailed extends HttpException
{
    public function __construct(?string $message = null, ?Throwable $previous = null)
    {
        parent::__construct(502, $message ?? __('payment.error.provider'), $previous);
    }
}
