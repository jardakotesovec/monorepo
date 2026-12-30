<?php

namespace App\Http\Controllers\Site\Concerns;

use App\Enums\AccessReason;
use App\Payments\AccessDecision;
use App\Queries\Articles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Routing\Page;
use Pkp\Core\Website\Head;
use Pkp\Galleys\Galley;

/**
 * From the address to the article, with 404 for what this reader may not know
 * of. The parts of the address are read by name, because some addresses have a
 * version in the middle.
 */
trait FindsArticles
{
    /**
     * The version in the address, or the current one.
     *
     * @param  bool  $mayHaveKey  whoever calls it asks abortUnlessVisible() where there is no key
     */
    private function findArticle(Request $request, Journal $journal, bool $mayHaveKey = false): Publication
    {
        $version = $request->route('publication');
        $publication = app(Articles::class)->find($journal, $request->route('address'), $version === null ? null : (int) $version) ?? abort(404);

        if (! $mayHaveKey) {
            $this->abortUnlessVisible($request, $publication);
        }

        return $publication;
    }

    private function abortUnlessVisible(Request $request, Publication $publication): void
    {
        abort_unless($publication->isPublished() || $request->user()?->can('preview', $publication), 404);
    }

    private function findGalley(Request $request, Publication $publication): Galley
    {
        $address = $request->route('galley');
        $publication->loadMissing('issue', 'galleys.submissionFile.genre', 'galleys.submissionFile.file');
        $galley = $publication->galleys->first(fn (Galley $galley) => $galley->url_path === $address)
            ?? (ctype_digit($address) ? $publication->galleys->find((int) substr($address, 0, 9)) : null);

        if ($galley?->isListed() ?? false) {
            return $galley;
        }

        // The file of an earlier version, which was the current one when somebody made the link.
        if ($request->route('publication') === null && $this->hasEarlierGalley($publication, $address)) {
            throw new HttpResponseException(redirect()->to($publication->url()));
        }

        abort(404);
    }

    private function hasEarlierGalley(Publication $publication, string $address): bool
    {
        return Galley::query()
            ->whereHas('publication', fn (Builder $versions) => $versions
                ->where('submission_id', $publication->submission_id)
                ->where('status', PublicationStatus::Published))
            ->whereUrlId($address)
            ->exists();
    }

    /** An article has one address, whatever others lead to it. The version, the galley and the query stay. */
    private function redirectToAddress(Request $request, Publication $publication, ?Galley $galley = null): ?RedirectResponse
    {
        $submission = $publication->submission;
        $hasVersion = $request->route('publication') !== null;
        $address = $hasVersion ? (string) $submission->id : ($publication->url_path ?: (string) $submission->id);

        if ($request->route('address') === $address && ($galley === null || $request->route('galley') === $galley->urlId())) {
            return null;
        }

        $path = $address.($hasVersion ? "/version/$publication->id" : '').($galley === null ? '' : "/{$galley->urlId()}");
        $query = $request->getQueryString();

        return redirect()->to(url("{$submission->context->path}/article/view/$path").($query === null ? '' : "?$query"));
    }

    /** What a reader sees who has no access: how to get it. */
    private function refuse(AccessDecision $decision, Publication $publication): RedirectResponse|Response|null
    {
        $journal = $publication->submission->context;

        return match (true) {
            $decision->granted => null,
            // That it exists is not public.
            $decision->reason === AccessReason::NotPublished => abort(404),
            $decision->reason === AccessReason::SignInRequired => redirect()->guest(Page::here('login')),
            default => response()->view('pages.article-locked', [
                'head' => Head::page($publication->fullTitle())->noIndex(),
                'publication' => $publication,
                'decision' => $decision,
                'issue' => $publication->issue?->published ? $publication->issue->setRelation('context', $journal) : null,
                'subscriptionsUrl' => route('context.about.subscriptions', $journal),
                'buyUrl' => url("$journal->path/article/buy/$publication->submission_id"),
                'buyIssueUrl' => $publication->issue ? url("$journal->path/issue/buy/{$publication->issue->urlId()}") : null,
            ], 403),
        };
    }
}
