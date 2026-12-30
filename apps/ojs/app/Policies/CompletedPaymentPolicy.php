<?php

namespace App\Policies;

use App\Enums\PaymentType;
use Illuminate\Auth\Access\Response;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class CompletedPaymentPolicy
{
    /** For the page of the payment: who has paid, and of a publication fee all authors. Managers have their list. */
    public function view(User $user, CompletedPayment $payment): Response
    {
        return $payment->user_id === $user->id || $this->isAuthor($user, $payment)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function isAuthor(User $user, CompletedPayment $payment): bool
    {
        $submission = $payment->payment_type === PaymentType::Publication ? Submission::find($payment->assoc_id) : null;

        return $submission !== null && $user->accessTo($submission)->isAuthor();
    }
}
