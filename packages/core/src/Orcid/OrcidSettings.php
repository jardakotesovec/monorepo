<?php

namespace Pkp\Core\Orcid;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Publications\WorkFacts;
use SensitiveParameter;

/**
 * How a context is connected to ORCID. The site can connect all its contexts
 * at once, then its data takes the place of theirs.
 */
final readonly class OrcidSettings
{
    private function __construct(
        public ?Context $context,
        private string $apiType,
        public string $clientId,
        #[SensitiveParameter] private string $clientSecret,
        private ?string $redirectBase,
    ) {}

    /** Null if ORCID is switched off or not set up completely. */
    public static function of(?Context $context): ?self
    {
        $site = Site::current();
        $owner = $site->orcid_enabled ? $site : $context;

        return ! $owner?->orcid_enabled || blank($owner->orcid_client_id) || blank($owner->orcid_client_secret) || blank($owner->orcid_api_type)
            ? null
            : new self($context, $owner->orcid_api_type, trim($owner->orcid_client_id), trim($owner->orcid_client_secret), $site->orcid_custom_redirect_base_url);
    }

    /** The same, but null as well on an installation that must not contact other services. */
    public static function active(?Context $context): ?self
    {
        return config('pkp.sandbox') ? null : self::of($context);
    }

    /** The same, but null as well where nothing is added to the records of people: only members may do that, and only for some kinds of works. */
    public static function forDeposits(?Context $context): ?self
    {
        $settings = blank(app(WorkFacts::class)->orcidType()) ? null : self::active($context);

        return $settings?->isMember() ? $settings : null;
    }

    /** Members of ORCID may write to the records of people who allow it. */
    public function isMember(): bool
    {
        return str_starts_with($this->apiType, 'member');
    }

    /** ORCID has a second website for trying things out, with iDs of its own. */
    public function isSandbox(): bool
    {
        return str_ends_with($this->apiType, 'Sandbox');
    }

    /** What people are asked to allow. */
    public function scope(): string
    {
        return $this->isMember() ? OrcidGrant::MEMBER_SCOPE : '/authenticate';
    }

    /** Where people sign in. */
    public function website(): string
    {
        return $this->isSandbox() ? 'https://sandbox.orcid.org/' : 'https://orcid.org/';
    }

    public function api(): string
    {
        return 'https://'.($this->isMember() ? 'api.' : 'pub.').($this->isSandbox() ? 'sandbox.' : '').'orcid.org/';
    }

    /** @return array{client_id: string, client_secret: string} */
    public function credentials(): array
    {
        return ['client_id' => $this->clientId, 'client_secret' => $this->clientSecret];
    }

    /**
     * The page of ORCID on which somebody confirms their iD.
     *
     * @param  string  $page  of the context, to which ORCID sends the person back: verify, authorizeOrcid or updateScope
     * @param  array<string, string|int>  $parameters  of that page
     */
    public function authorizationUrl(string $page, array $parameters): string
    {
        $back = url()->forAnyLanguage(fn () => url(($this->context->path ?? 'index')."/orcid/$page"));

        if (filled($this->redirectBase)) {
            // For a server that ORCID's users reach at another address than the one it knows of.
            $back = preg_replace('#^https?://[^/]+/#', addcslashes(rtrim($this->redirectBase, '/').'/', '\\$'), $back);
        }

        return $this->website().'oauth/authorize?'.http_build_query([
            'client_id' => $this->clientId,
            'response_type' => 'code',
            'scope' => $this->scope(),
            'redirect_uri' => $back.'?'.http_build_query($parameters),
        ]);
    }
}
