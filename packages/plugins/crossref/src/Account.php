<?php

namespace Crossref;

use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;
use SensitiveParameter;

/** What a context has entered in the settings of the plugin about itself and its account. */
final readonly class Account
{
    private function __construct(
        public string $depositorName,
        public string $depositorEmail,
        public string $username,
        #[SensitiveParameter]
        public string $password,
        public bool $isTest,
    ) {}

    public static function of(Context $context): self
    {
        $settings = app(PluginManager::class)->settings('crossref', $context);

        return new self(
            (string) $settings->get('depositor_name'),
            (string) $settings->get('depositor_email'),
            (string) $settings->get('username'),
            (string) $settings->get('password'),
            (bool) $settings->get('test_mode'),
        );
    }

    public function canSignIn(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    /** Whether Crossref can be asked for something without anybody waiting for it. */
    public function canAsk(): bool
    {
        return $this->canSignIn() && ! config('pkp.sandbox');
    }
}
