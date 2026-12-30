<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\User;

final class CompletedPaymentPolicy
{
    /** For the page of the payment. Managers have their list. */
    public function view(User $user, CompletedPayment $payment): Response
    {
        return $payment->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
