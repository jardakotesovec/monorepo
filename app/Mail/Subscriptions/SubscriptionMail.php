<?php

namespace App\Mail\Subscriptions;

use App\Mail\TemplateMail;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\SubscriptionVariables;
use App\Models\Subscription;

abstract class SubscriptionMail extends TemplateMail
{
    protected const array SOURCES = [JournalVariables::class, SubscriptionVariables::class];

    public function __construct(protected readonly Subscription $subscription)
    {
        parent::__construct($subscription->loadMissing('journal')->journal, new SubscriptionVariables($subscription));

        // Who looks after the subscriptions, not the main contact.
        if (filled($subscription->journal->subscription_email)) {
            $this->from($subscription->journal->subscription_email, $subscription->journal->subscription_name);
        }
    }
}
