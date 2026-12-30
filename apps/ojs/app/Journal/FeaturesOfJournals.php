<?php

namespace App\Journal;

use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;

final class FeaturesOfJournals extends ContextFeatures
{
    public function of(Journal $journal): array
    {
        // Subscriptions are also sold without payments: by letter.
        $usesPayments = $journal->payments_enabled || $journal->publishing_mode === PublishingMode::Subscription;

        return [
            ...parent::of($journal),
            'payments' => $usesPayments,
            'publicationFee' => $journal->payments_enabled && $journal->publication_fee > 0,
            // Institutions subscribe, and have their own usage statistics.
            'institutions' => $usesPayments || $journal->hasInstitutionStatistics(),
        ];
    }
}
