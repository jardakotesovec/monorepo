<?php

namespace Datacite;

use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Plugins\PluginManager;
use SensitiveParameter;

/** What a journal has entered: its account, or the one for tests while it tries things out. */
final readonly class Account
{
    private function __construct(
        public string $username,
        #[SensitiveParameter]
        public string $password,
        public bool $isTest,
        private string $testPrefix,
    ) {}

    public static function of(Journal $journal): self
    {
        $settings = app(PluginManager::class)->settings('datacite', $journal);
        $isTest = (bool) $settings->get('test_mode');

        return new self(
            (string) $settings->get($isTest ? 'test_username' : 'username'),
            (string) $settings->get($isTest ? 'test_password' : 'password'),
            $isTest,
            (string) $settings->get('test_doi_prefix'),
        );
    }

    public function canSignIn(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    /** The test system does not know the prefix of the journal. */
    public function doi(Doi $doi): string
    {
        return $this->isTest ? (string) preg_replace('~^[^/]+/~', "$this->testPrefix/", $doi->doi) : $doi->doi;
    }

    /** In tests nothing leads to the real pages. */
    public function address(string $address): string
    {
        return $this->isTest ? (string) preg_replace('~^https?://[^/]+~', 'https://example.com', $address) : $address;
    }
}
