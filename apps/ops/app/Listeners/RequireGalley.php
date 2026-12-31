<?php

namespace App\Listeners;

use Pkp\Core\Events\CheckingSubmission;
use Pkp\Core\Models\Genre;
use Pkp\Galleys\Galley;

/**
 * Readers need something to read before a preprint can be submitted, and one galley of each component that the server requires.
 * A link to another place is enough for the text.
 */
final class RequireGalley
{
    public function handle(CheckingSubmission $event): void
    {
        $galleys = $event->submission->currentPublication()->firstOrFail()->galleys()->with('submissionFile.genre')->get();
        $hasText = $galleys->contains(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary());
        $hasLink = $galleys->contains(fn (Galley $galley) => $galley->isRemote());
        $uploaded = $galleys->reject(fn (Galley $galley) => $galley->isRemote())->pluck('submissionFile.genre_id');

        $missing = $event->submission->context->genres()->enabled()->where('required', 1)->get()
            ->reject(fn (Genre $genre) => $uploaded->contains($genre->genre_id) || ($hasLink && ! $genre->supplementary && ! $genre->dependent))
            ->map(fn (Genre $genre) => (string) $genre->name);

        if ($missing->isNotEmpty()) {
            $event->problems->add('galleys', $missing->count() === 1
                ? __('submission.files.required.genre', ['genre' => $missing->first()])
                : __('submission.files.required.genres', ['genres' => $missing->implode(__('common.commaListSeparator'))]));
        } elseif (! $hasText) {
            $event->problems->add('galleys', __('author.submit.noFiles'));
        }
    }
}
