<?php

/* Called by the seed.php of the core: guidelines for reviewers, and subscriptions, so that somebody has to manage them. */

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;

return function (Journal $journal): void {
    $journal->update([
        'review_guidelines' => ['en' => '<p>Be fair to the moss.</p>'],
        'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'currency' => 'CAD',
        'subscription_name' => 'Thistle Bogwater', 'subscription_email' => 'bogwater@example.org', 'subscription_mailing_address' => 'Bog 1, Vancouver',
    ]);
};
