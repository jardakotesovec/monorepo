<?php

namespace App\Mail\Subscriptions;

use App\Mail\Variables\SubscriptionVariables;
use App\Models\Subscription;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variables\ContextVariables;

abstract class SubscriptionMail extends TemplateMail
{
    protected const array SOURCES = [ContextVariables::class, SubscriptionVariables::class];

    public function __construct(protected readonly Subscription $subscription)
    {
        parent::__construct($subscription->loadMissing('context')->context, new SubscriptionVariables($subscription));

        // Who looks after the subscriptions, not the main contact.
        if (filled($subscription->context->subscription_email)) {
            $this->from($subscription->context->subscription_email, $subscription->context->subscription_name);
        }
    }
}
