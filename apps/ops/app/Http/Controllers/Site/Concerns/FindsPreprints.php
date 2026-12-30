<?php

namespace App\Http\Controllers\Site\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\Works;
use Pkp\Galleys\Galley;

/**
 * From the address to the preprint, with 404 for what this reader may not know
 * of. The parts of the address are read by name, because some addresses have a
 * version in the middle.
 */
trait FindsPreprints
{
    /**
     * The version in the address, or the current one.
     *
     * @param  bool  $mayHaveKey  whoever calls it asks abortUnlessVisible() where there is no key
     */
    private function findPreprint(Request $request, Server $server, bool $mayHaveKey = false): Publication
    {
        $version = $request->route('publication');
        $publication = app(Works::class)->find($server, $request->route('address'), $version === null ? null : (int) $version) ?? abort(404);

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
        $publication->loadMissing('galleys.submissionFile.genre', 'galleys.submissionFile.file');
        // In version 3 the id led nowhere as soon as the galley had a path.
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

    /** A preprint has one address, whatever others lead to it. The version, the galley and the query stay. */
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

        return redirect()->to(url("{$submission->context->path}/preprint/view/$path").($query === null ? '' : "?$query"));
    }
}
