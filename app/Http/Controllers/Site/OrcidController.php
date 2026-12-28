<?php

namespace App\Http\Controllers\Site;

use App\Actions\Orcid\AnswerOrcidRequest;
use App\Auth\Impersonation;
use App\Enums\ContributorType;
use App\Models\Contributor;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Site;
use App\Models\User;
use App\Orcid\OrcidGrant;
use App\Orcid\OrcidRefused;
use App\Orcid\OrcidService;
use App\Orcid\OrcidSettings;
use App\Orcid\OrcidSignIn;
use App\Routing\Page;
use App\Support\CurrentJournal;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/**
 * Where people come to from ORCID: from links in emails, with a token that says
 * who they are, or because they connect their own account.
 */
final readonly class OrcidController
{
    public function __construct(private OrcidService $orcid, private OrcidSignIn $signIn, private AnswerOrcidRequest $answer, private CurrentJournal $journal) {}

    /** Explains why authors are asked for their iD. Emails to them link to it, also when ORCID is not in use any more. */
    public function about(): View
    {
        // The site can connect all journals to ORCID at once.
        $site = Site::current();
        $owner = $site->orcid_enabled ? $site : $this->journal->get() ?? $site;
        $isMember = str_starts_with((string) $owner->orcid_api_type, 'member');

        return view('pages.orcid', [
            'head' => Head::page(__('orcid.about.title')),
            'howAndWhy' => __($isMember ? 'orcid.about.howAndWhyMemberAPI' : 'orcid.about.howAndWhyPublicAPI'),
            // Around the icon, which in the text would come from the website of ORCID.
            'display' => preg_split('/<img[^>]*>/', __('orcid.about.display'), 2),
        ]);
    }

    /** A contributor confirms the own iD. */
    public function verify(Request $request, Journal $journal): Response
    {
        $contributors = $this->contributors($journal, $request->integer('state'), $request->query('token'));

        if ($contributors->isEmpty()) {
            return $this->show(false, __($this->isVerified($journal, $request) ? 'orcid.verify.duplicateOrcid' : 'orcid.verify.failure'));
        }

        return $this->answer($request, $journal, $contributors, fn (OrcidGrant $grant) => $this->connectContributors($contributors, $grant), fn () => $this->answer->deny($contributors));
    }

    /** Somebody whose iD is known allows the journal to write to the record. */
    public function updateScope(Request $request, Journal $journal): Response
    {
        if ($request->query('itemType') === 'work') {
            $contributors = $this->contributors($journal, $request->integer('itemId'), $request->query('token'));

            return $contributors->isEmpty()
                ? $this->show(false, __('orcid.verify.failure'))
                : $this->answer($request, $journal, $contributors, fn (OrcidGrant $grant) => $this->connectContributors($contributors, $grant), fn () => $this->answer->deny($contributors));
        }

        $review = $request->query('itemType') !== 'review' ? null : ReviewAssignment::query()
            ->where('reviewer_id', $request->integer('userId'))
            ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $journal->id))
            ->find($request->integer('itemId'));
        $reviewer = $review?->reviewer;

        if ($reviewer === null || $reviewer->disabled || ! self::hasToken($reviewer, $request->query('token'))) {
            return $this->show(false, __('orcid.verify.failure'));
        }

        return $this->answer($request, $journal, collect([$reviewer]), function (OrcidGrant $grant) use ($reviewer, $journal) {
            $this->answer->connectReviewer($reviewer, $journal, $grant);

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
        $settings = OrcidSettings::active($this->journal->get());

        return $settings === null
            ? $this->show(false, __('orcid.notInUse'))
            : redirect()->away($this->signIn->begin($settings, $purpose, Page::local($request->query('source')) ?? $this->start($purpose)));
    }

    /** They come back. */
    public function authorizeOrcid(Request $request, Impersonation $impersonation): RedirectResponse|Response
    {
        $way = $this->signIn->return($request->query('state'));
        $settings = OrcidSettings::active($this->journal->get());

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
    private function answer(Request $request, Journal $journal, Collection $people, callable $connect, callable $deny): Response
    {
        $settings = OrcidSettings::active($journal);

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
                ! OrcidSettings::active($submission->journal)?->isMember() => null,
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
    private function contributors(Journal $journal, int $publicationId, mixed $token): Collection
    {
        $publication = Publication::query()->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $journal->id))->find($publicationId);

        return $publication === null ? collect() : Contributor::query()
            ->where('contributor_type', ContributorType::Person)
            ->whereHas('publication', fn ($versions) => $versions->where('submission_id', $publication->submission_id))
            ->with('publication.submission.journal')
            ->orderBy('author_id')
            ->get()->toBase()
            ->filter(fn (Contributor $contributor) => self::hasToken($contributor, $token))->values();
    }

    private static function hasToken(User|Contributor $person, mixed $token): bool
    {
        return is_string($token) && $token !== '' && filled($person->orcid_email_token) && hash_equals($person->orcid_email_token, $token);
    }

    /** The link was used before. */
    private function isVerified(Journal $journal, Request $request): bool
    {
        return Contributor::query()
            ->where('publication_id', $request->integer('state'))
            ->whereHas('publication.submission', fn ($submissions) => $submissions->where('context_id', $journal->id))
            ->find($request->integer('author_id'))?->hasVerifiedOrcid() ?? false;
    }

    /** @param 'register'|'profile'|'invitation' $purpose */
    private function start(string $purpose): string
    {
        $url = $purpose === 'profile' ? url(($this->journal->get()->path ?? 'index').'/user/profile') : Page::here('register');

        return (string) parse_url($url, PHP_URL_PATH);
    }

    /**
     * @param  string  $text  what went wrong, or the iD that was connected
     * @param  list<string>|null  $details  null for the advice to turn to the journal
     */
    private function show(bool $isDone, string $text, ?array $details = null, ?string $back = null): Response
    {
        $journal = $this->journal->get();
        $home = url($journal->path ?? '/');

        return response()->view('orcid.result', [
            'orcid' => $isDone ? $text : null,
            'error' => $isDone ? null : $text,
            'details' => $details ?? [__('orcid.failure.contact')],
            'journalName' => $journal === null ? (string) Site::current()->title : (string) $journal->name,
            'back' => $back ?? $home,
        ])->withHeaders($isDone ? ['Refresh' => "10;url=$home"] : []);
    }
}
