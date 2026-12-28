<?php

namespace Crossref;

use App\Models\Journal;
use App\Plugins\PluginManager;
use SensitiveParameter;

/** What a journal has entered in the settings of the plugin. */
final readonly class Account
{
    private function __construct(
        public string $depositorName,
        public string $depositorEmail,
        public string $username,
        #[SensitiveParameter]
        public string $password,
        public bool $isTest,
        public bool $hasCrossmark,
        public bool $hasCitedBy,
        /** DOI of the page where the journal says how it corrects and withdraws articles. */
        public ?string $updatePolicyDoi,
    ) {}

    public static function of(Journal $journal): self
    {
        $settings = app(PluginManager::class)->settings('crossref', $journal);

        return new self(
            (string) $settings->get('depositor_name'),
            (string) $settings->get('depositor_email'),
            (string) $settings->get('username'),
            (string) $settings->get('password'),
            (bool) $settings->get('test_mode'),
            (bool) $settings->get('crossmark'),
            (bool) $settings->get('cited_by'),
            $settings->get('update_policy_doi') ?: null,
        );
    }

    public function canSignIn(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    /** Whether Crossref can be asked for something without anybody waiting for it. */
    public function canAsk(): bool
    {
        return $this->canSignIn() && ! config('ojs.sandbox');
    }
}
