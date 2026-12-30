<?php

namespace App\Enums;

use App\Queries\PaymentList;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Support\Html;

/** What a payment is for. A press sells single files of its publication formats. */
enum PaymentType: int implements PaymentKind
{
    case PurchaseFile = 1;

    public function label(): string
    {
        return __('payment.type.purchaseFile');
    }

    public function itemClass(): string
    {
        return SubmissionFile::class;
    }

    public function describe(?int $itemId): string
    {
        return Html::text(PaymentList::nameOf(SubmissionFile::query()->find($itemId))) ?: $this->label();
    }

    public function contactIn(Press $press): array
    {
        return [$press->contact_email, $press->contact_name];
    }
}
