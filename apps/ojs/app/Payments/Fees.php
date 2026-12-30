<?php

namespace App\Payments;

use App\Enums\PaymentType;
use Pkp\Core\Decisions\AuthorFee;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Submission;
use Pkp\Core\Payments\PaymentMethods;
use Pkp\Core\Payments\Price;

/** What the journal asks money for at present. */
final readonly class Fees extends AuthorFee
{
    public function __construct(private PaymentMethods $methods) {}

    /** Null if nothing has to be paid: there is no such fee, or payments are not set up. */
    public function of(Journal $journal, PaymentType $type): ?Price
    {
        $amount = match ($type) {
            PaymentType::Publication => $journal->publication_fee,
            PaymentType::PurchaseArticle => $journal->purchase_article_fee,
            PaymentType::PurchaseIssue => $journal->purchase_issue_fee,
            default => null,
        };

        $price = new Price((float) $amount, $journal->currency);

        return (float) $price->amount > 0 && $this->methods->of($journal) !== null ? $price : null;
    }

    /** What the authors still have to pay before the article can be published. Null if it is paid or waived, too. */
    public function dueFor(Submission $submission): ?Price
    {
        return $submission->completedPayments()->where('payment_type', PaymentType::Publication)->exists()
            ? null
            : $this->of($submission->loadMissing('context')->context, PaymentType::Publication);
    }
}
