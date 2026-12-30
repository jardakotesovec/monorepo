<?php

namespace App\Mail\Variables;

use App\Models\Subscription;
use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\Variables;
use Pkp\Core\Support\Html;

final class SubscriptionVariables extends Variables
{
    public function __construct(private readonly Subscription $subscription)
    {
        parent::__construct($subscription->loadMissing('context')->context);
    }

    #[Variable('emailTemplate.variable.subscription.subscriberDetails')]
    public function subscriberDetails(): HtmlString
    {
        $user = $this->subscription->loadMissing('user')->user;

        return $this->lines([$user->name(), $user->affiliation->best(), $user->phone, $user->email]);
    }

    #[Variable('emailTemplate.variable.subscription.subscriptionSignature')]
    public function subscriptionSignature(): HtmlString
    {
        $journal = $this->context();

        return $this->lines([
            $journal?->subscription_name,
            new HtmlString(nl2br(Html::clean($journal?->subscription_mailing_address))),
            filled($journal?->subscription_phone) ? __('user.phone').": $journal->subscription_phone" : null,
            filled($journal?->subscription_email) ? __('user.email').": $journal->subscription_email" : null,
        ]);
    }

    #[Variable('emailTemplate.variable.subscription.expiryDate')]
    public function expiryDate(): string
    {
        return (string) $this->shortDate($this->subscription->date_end);
    }

    #[Variable('emailTemplate.variable.subscription.membership')]
    public function membership(): string
    {
        return (string) $this->subscription->membership;
    }

    #[Variable('emailTemplate.variable.subscription.subscriptionType')]
    public function subscriptionType(): string
    {
        $type = $this->subscription->loadMissing('type')->type;

        return "$type->name - {$type->durationText()} - $type->cost $type->currency_code_alpha";
    }

    #[Variable('emailTemplate.variable.subscription.subscriptionUrl')]
    public function subscriptionUrl(): string
    {
        $institutional = $this->subscription->loadMissing('type')->type->institutional;

        return $this->page('payments').($institutional ? '#institutional' : '#individual');
    }

    /** @param list<string|HtmlString|null> $lines */
    private function lines(array $lines): HtmlString
    {
        return new HtmlString(collect($lines)->map(fn ($line) => e($line))->filter()->implode('<br>'));
    }
}
