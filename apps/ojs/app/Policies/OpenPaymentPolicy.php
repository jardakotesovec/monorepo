<?php

namespace App\Policies;

use App\Enums\PaymentType;
use Illuminate\Auth\Access\Response;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class OpenPaymentPolicy
{
    /** Who asked for it. A publication fee can be paid by any of the authors. To others it does not exist. */
    public function pay(User $user, OpenPayment $payment): Response
    {
        return $payment->user_id === $user->id || $this->isAuthor($user, $payment)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** Take the money, or withdraw the request. Not for the own article, and the name of the payer is that of an author. */
    public function manage(User $user, OpenPayment $payment): Response
    {
        $submission = $this->submission($payment);
        $access = $submission ? $user->accessTo($submission) : null;

        return $submission !== null && ($access->isAuthor() || $access->reviewsWith?->hidesAuthor())
            ? Response::denyAsNotFound()
            : Response::allow();
    }

    private function isAuthor(User $user, OpenPayment $payment): bool
    {
        $submission = $payment->payment_type === PaymentType::Publication ? $this->submission($payment) : null;

        return $submission !== null && $user->accessTo($submission)->isAuthor();
    }

    /** That the authors pay for. Readers pay for articles, too. */
    private function submission(OpenPayment $payment): ?Submission
    {
        return in_array($payment->payment_type, [PaymentType::Publication, PaymentType::Submission, PaymentType::FastTrack], true)
            ? Submission::find($payment->assoc_id)
            : null;
    }
}
