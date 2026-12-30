<?php

namespace App\Enums;

use App\Models\Issue;
use App\Models\Subscription;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Payments\PaymentKind;

/** What a payment is for. Decides what its assoc_id refers to. */
enum PaymentType: int implements PaymentKind
{
    case RenewSubscription = 2;
    case PurchaseArticle = 3;
    case Publication = 7;
    case PurchaseSubscription = 8;
    case PurchaseIssue = 9;

    // No longer offered. They remain in the payment history of older journals.
    case Membership = 1;
    case Donation = 4;
    case Submission = 5;
    case FastTrack = 6;
    case Gift = 16;

    public function label(): string
    {
        return __(match ($this) {
            self::PurchaseSubscription, self::RenewSubscription => 'payment.type.subscription',
            self::PurchaseArticle => 'payment.type.purchaseArticle',
            self::PurchaseIssue => 'payment.type.purchaseIssue',
            self::Publication => 'payment.type.publication',
            self::Submission => 'payment.type.submission',
            self::FastTrack => 'payment.type.fastTrack',
            self::Membership => 'payment.type.membership',
            self::Donation, self::Gift => 'payment.type.donation',
        });
    }

    public function itemClass(): ?string
    {
        return match ($this) {
            self::PurchaseArticle, self::Publication, self::Submission, self::FastTrack => Submission::class,
            self::PurchaseIssue => Issue::class,
            self::PurchaseSubscription, self::RenewSubscription => Subscription::class,
            self::Membership, self::Donation, self::Gift => null,
        };
    }

    public function describe(?int $itemId): string
    {
        $type = $this->itemClass() === Subscription::class ? Subscription::query()->with('type')->find($itemId)?->type : null;

        return $this->label().($type === null ? '' : " ($type->name)");
    }

    public function contactIn(Journal $journal): array
    {
        return $this->itemClass() === Subscription::class
            ? Subscription::contactIn($journal)
            : [$journal->contact_email, $journal->contact_name];
    }

    /**
     * @param  class-string<Model>  $class
     * @return list<self> the types that pay for this kind of thing
     */
    public static function forItem(string $class): array
    {
        return array_values(array_filter(self::cases(), fn (self $type) => $type->itemClass() === $class));
    }
}
