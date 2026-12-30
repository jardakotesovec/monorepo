<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Pkp\Core\Actions\Orcid\AnswerOrcidRequest;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Orcid\OrcidGrant;
use Pkp\Core\Orcid\OrcidRefused;
use Pkp\Core\Orcid\OrcidService;
use Pkp\Core\Orcid\OrcidSettings;
use Pkp\Core\Orcid\OrcidSignIn;
use Pkp\Core\Routing\Page;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Head;

/**
 * Where people come to from ORCID: from links in emails, with a token that says
 * who they are, or because they connect their own account.
 */
final readonly class OrcidController
{
    public function __construct(private OrcidService $orcid, private OrcidSignIn $signIn, private AnswerOrcidRequest $answer, private CurrentContext $context) {}

    /** Explains why authors are asked for their iD. Emails to them link to it, also when ORCID is not in use any more. */
    public function about(): View
    {
        // The site can connect all contexts to ORCID at once.
        $site = Site::current();
        $owner = $site->orcid_enabled ? $site : $this->context->get() ?? $site;
        $isMember = str_starts_with((string) $owner->orcid_api_type, 'member');

        return view('pages.orcid', [
            'head' => Head::page(__('orcid.about.title')),
            'howAndWhy' => __($isMember ? 'orcid.about.howAndWhyMemberAPI' : 'orcid.about.howAndWhyPublicAPI'),
            // Around the icon, which in the text would come from the website of ORCID.
            'display' => preg_split('/<img[^>]*>/', __('orcid.about.display'), 2),
        ]);
    }

    /** A contributor confirms the own iD. */
    public function verify(Request $request, Context $context): Response
    {
        $contributors = $this->contributors($context, $request->integer('state'), $request->query('token'));

        if ($contributors->isEmpty()) {
            return $this->show(false, __($this->isVerified($context, $request) ? 'orcid.verify.duplicateOrcid' : 'orcid.verify.failure'));
        }

        return $this->answer($request, $context, $contributors, fn (OrcidGrant $grant) => $this->connectContributors($contributors, $grant), fn () => $this->answer->deny($contributors));
    }

    /** Somebody whose iD is known allows the context to write to the record. */
    public function updateScope(Request $request, Context $context): Response
    {
        if ($request->query('itemType') === 'work') {
            $contributors = $this->contributors($context, $request->integer('itemId'), $request->query('token'));

            return $contributors->isEmpty()
                ? $this->show(false, __('orcid.verify.failure'))
                : $this->answer($request, $context, $contributors, fn (OrcidGrant $grant) => $this->connectContributors($contributors, $grant), fn () => $this->answer->deny($contributors));
        }

        $review = $request->query('itemType') !== 'review' ? null : ReviewAssignment::query()
            ->where('reviewer_id', $request->integer('userId'))
            ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $context->id))
            ->find($request->integer('itemId'));
        $reviewer = $review?->reviewer;

        if ($reviewer === null || $reviewer->disabled || ! self::hasToken($reviewer, $request->query('token'))) {
            return $this->show(false, __('orcid.verify.failure'));
        }

        return $this->answer($request, $context, collect([$reviewer]), function (OrcidGrant $grant) use ($reviewer, $context) {
            $this->answer->connectReviewer($reviewer, $context, $grant);

            return [__('orcid.verify.review.success')];
        }, fn () => $reviewer->denyOrcid());
    }

    /** Sends somebody to ORCID who connects the own iD with an account, one that they have or one that they are about to make. */
    public function connect(Request $request, Impersonation $impersonation): RedirectResponse|Response
    {
        $purpose = $request->query('for');
        abort_unless(in_array($purpose, ['register', 'profile', 'invitation'], true), 404);

        if ($purpose === 'profile' && $request->user() === null) {
            return redirect()->guest(Page::here('login'));
        }

        abort_if($purpose === 'profile' && $impersonation->impersonatorId() !== null, 403, __('orcid.connect.ownOnly'));
        $settings = OrcidSettings::active($this->context->get());

        return $settings === null
            ? $this->show(false, __('orcid.notInUse'))
            : redirect()->away($this->signIn->begin($settings, $purpose, Page::local($request->query('source')) ?? $this->start($purpose)));
    }

    /** They come back. */
    public function authorizeOrcid(Request $request, Impersonation $impersonation): RedirectResponse|Response
    {
        $way = $this->signIn->return($request->query('state'));
        $settings = OrcidSettings::active($this->context->get());

        if ($way === null || $settings === null) {
            return $this->show(false, __($settings === null ? 'orcid.notInUse' : 'orcid.authFailure'), []);
        }

        ['purpose' => $purpose, 'back' => $back] = $way;
        $user = $request->user();
        abort_if($purpose === 'profile' && ($user === null || $impersonation->impersonatorId() !== null), 403, __('orcid.connect.ownOnly'));

        if ($request->query('error') === 'access_denied') {
            return redirect()->away($back)->with('error', __('orcid.verify.denied'));
        }

        try {
            $grant = $this->grant($request, $settings);
            $profile = $purpose === 'profile' ? [] : rescue(fn () => $this->orcid->profile($settings, $grant), []);
        } catch (OrcidRefused $refusal) {
            return $this->show(false, $refusal->getMessage(), [], $back);
        } catch (ConnectionException|RequestException) {
            return $this->show(false, __('orcid.unreachable'), [], $back);
        }

        $purpose === 'profile' ? $user->connectOrcid($grant) : $this->signIn->wait($grant, $profile);

        return redirect()->away($back)->with('status', __('orcid.connect.done'));
    }

    /**
     * @param  Collection<int, covariant User|Contributor>  $people  for whom it is
     * @param  callable(OrcidGrant): list<string>  $connect  gives what to tell the person
     * @param  callable(): mixed  $deny
     */
    private function answer(Request $request, Context $context, Collection $people, callable $connect, callable $deny): Response
    {
        $settings = OrcidSettings::active($context);

        if ($settings === null) {
            return $this->show(false, __('orcid.notInUse'));
        }

        if ($request->query('error') === 'access_denied') {
            $deny();

            return $this->show(false, __('orcid.verify.denied'));
        }

        try {
            $grant = $this->grant($request, $settings);
        } catch (OrcidRefused $refusal) {
            return $this->show(false, $refusal->getMessage());
        } catch (ConnectionException|RequestException) {
            // The link still works.
            return $this->show(false, __('orcid.unreachable'));
        }

        // Whoever else opens the link, or is still signed in at ORCID, must not take the place of the person.
        if ($people->contains(fn (User|Contributor $person) => $person->hasOtherOrcid($grant))) {
            return $this->show(false, __('orcid.verify.otherOrcid', ['orcid' => $grant->orcid]));
        }

        return $this->show(true, $grant->orcid, $connect($grant));
    }

    private function grant(Request $request, OrcidSettings $settings): OrcidGrant
    {
        $code = $request->query('code');

        return is_string($code) && $code !== '' ? $this->orcid->exchange($settings, $code) : throw new OrcidRefused(__('orcid.authFailure'));
    }

    /**
     * @param  Collection<int, Contributor>  $contributors
     * @return list<string>
     */
    private function connectContributors(Collection $contributors, OrcidGrant $grant): array
    {
        $this->answer->connect($contributors, $grant);
        $submission = $contributors->first()->publication->submission;

        return array_values(array_filter([
            __('orcid.verify.success'),
            match (true) {
                OrcidSettings::forDeposits($submission->context) === null => null,
                $contributors->contains(fn (Contributor $contributor) => $contributor->publication->isPublished()) => __('orcid.verify.sendSubmissionToOrcid.soon'),
                default => __('orcid.verify.sendSubmissionToOrcid.notpublished'),
            },
        ]));
    }

    /**
     * Whoever the token was sent to, in all versions of the submission: a later one was copied with the token.
     *
     * @return Collection<int, Contributor>
     */
    private function contributors(Context $context, int $publicationId, mixed $token): Collection
    {
        $publication = Publication::query()->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $context->id))->find($publicationId);

        return $publication === null ? collect() : Contributor::query()
            ->where('contributor_type', ContributorType::Person)
            ->whereHas('publication', fn ($versions) => $versions->where('submission_id', $publication->submission_id))
            ->with('publication.submission.context')
            ->orderBy('author_id')
            ->get()->toBase()
            ->filter(fn (Contributor $contributor) => self::hasToken($contributor, $token))->values();
    }

    private static function hasToken(User|Contributor $person, mixed $token): bool
    {
        return is_string($token) && $token !== '' && filled($person->orcid_email_token) && hash_equals($person->orcid_email_token, $token);
    }

    /** The link was used before. */
    private function isVerified(Context $context, Request $request): bool
    {
        return Contributor::query()
            ->where('publication_id', $request->integer('state'))
            ->whereHas('publication.submission', fn ($submissions) => $submissions->where('context_id', $context->id))
            ->find($request->integer('author_id'))?->hasVerifiedOrcid() ?? false;
    }

    /** @param 'register'|'profile'|'invitation' $purpose */
    private function start(string $purpose): string
    {
        $url = $purpose === 'profile' ? url(($this->context->get()->path ?? 'index').'/user/profile') : Page::here('register');

        return (string) parse_url($url, PHP_URL_PATH);
    }

    /**
     * @param  string  $text  what went wrong, or the iD that was connected
     * @param  list<string>|null  $details  null for the advice to turn to the context
     */
    private function show(bool $isDone, string $text, ?array $details = null, ?string $back = null): Response
    {
        $context = $this->context->get();
        $home = url($context->path ?? '/');

        return response()->view('orcid.result', [
            'orcid' => $isDone ? $text : null,
            'error' => $isDone ? null : $text,
            'details' => $details ?? [__('orcid.failure.contact')],
            'journalName' => $context === null ? (string) Site::current()->title : (string) $context->name,
            'back' => $back ?? $home,
        ])->withHeaders($isDone ? ['Refresh' => "10;url=$home"] : []);
    }
}
