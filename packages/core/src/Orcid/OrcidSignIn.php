<?php

namespace Pkp\Core\Orcid;

use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;

/**
 * Somebody connects their own iD: they go to ORCID and come back to the page
 * where they were. Who has no account yet, takes the iD along until it is made.
 */
final readonly class OrcidSignIn
{
    private const string WAY = 'orcid.way';

    private const string WAITING = 'orcid.waiting';

    public function __construct(private Session $session) {}

    /**
     * @param  'register'|'profile'|'invitation'  $purpose
     * @param  string  $back  a path of this site
     * @return string where to send the browser
     */
    public function begin(OrcidSettings $settings, string $purpose, string $back): string
    {
        // Nobody else can send the person back with an iD that is not theirs.
        $this->session->put(self::WAY, ['state' => $state = Str::random(40), 'purpose' => $purpose, 'back' => $back]);

        return $settings->authorizationUrl('authorizeOrcid', ['targetOp' => $purpose, 'state' => $state]);
    }

    /** @return array{purpose: string, back: string}|null null if this browser did not set out from here */
    public function return(mixed $state): ?array
    {
        $way = $this->session->pull(self::WAY);

        return is_array($way) && is_string($state) && hash_equals($way['state'], $state) ? $way : null;
    }

    /** @param array<string, string|null> $profile */
    public function wait(OrcidGrant $grant, array $profile): void
    {
        $this->session->put(self::WAITING, Crypt::encrypt(['grant' => $grant, 'profile' => $profile, 'until' => now()->addHour()]));
    }

    /** @return array{grant: OrcidGrant, profile: array<string, string|null>}|null */
    public function waiting(): ?array
    {
        $waiting = $this->session->get(self::WAITING);
        $waiting = is_string($waiting) ? rescue(fn () => Crypt::decrypt($waiting), report: false) : null;

        return $waiting !== null && $waiting['until']->isFuture() ? $waiting : null;
    }

    /**
     * For a form that makes an account.
     *
     * @param  'register'|'invitation'  $purpose
     * @return array{url: string, connected: string|null}|null null if the context does not use ORCID
     */
    public function offer(?Context $context, string $purpose, Request $request): ?array
    {
        return OrcidSettings::active($context) === null ? null : [
            'url' => Page::of($context, 'orcid.connect', ['for' => $purpose, 'source' => $request->getRequestUri()]),
            'connected' => $this->waiting()['grant']->orcid ?? null,
        ];
    }

    /** The account is there now. */
    public function giveTo(User $user): void
    {
        if ($waiting = $this->waiting()) {
            $user->connectOrcid($waiting['grant']);
        }

        $this->session->forget(self::WAITING);
    }
}
