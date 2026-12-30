<?php

namespace Crossref\Ojs;

use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;

/** What a journal has chosen to show its readers with the help of Crossref. */
final readonly class ReaderServices
{
    private function __construct(
        public bool $hasCrossmark,
        public bool $hasCitedBy,
        /** DOI of the page where the journal says how it corrects and withdraws articles. */
        public ?string $updatePolicyDoi,
    ) {}

    public static function of(Journal $journal): self
    {
        $settings = app(PluginManager::class)->settings('crossref', $journal);

        return new self((bool) $settings->get('crossmark'), (bool) $settings->get('cited_by'), $settings->get('update_policy_doi') ?: null);
    }
}
