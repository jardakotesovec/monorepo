<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

final class OpenPaymentPolicy
{
    /** Who asked for it. To others it does not exist. */
    public function pay(User $user, OpenPayment $payment): Response
    {
        return $payment->user_id === $user->id ? Response::allow() : Response::denyAsNotFound();
    }
}
