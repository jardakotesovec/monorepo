<?php

namespace App\Publications;

use App\Files\PublicFiles;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\User;
use App\Support\Localized;
use Illuminate\Support\Collection;

/** The cover of a version in each language. Versions share the files until one of them gets another cover. */
final readonly class CoverImages
{
    public function __construct(private PublicFiles $files) {}

    /**
     * Take what a form says. Call it in the transaction that saves the publication.
     *
     * @param  array<string, array{uploadId?: int, altText?: string|null}|null>|null  $covers  by language
     */
    public function set(Publication $publication, ?array $covers, User $user): void
    {
        $present = $publication->cover_image->all();
        $others = $this->usedByOtherVersions($publication);

        foreach ($covers ?? array_fill_keys(array_keys($present), null) as $locale => $new) {
            $current = $present[$locale] ?? null;
            $isReplaced = $new === null || isset($new['uploadId']);

            $publication->patch(['cover_image' => [$locale => $this->files->replace(
                $publication->submission->journal,
                // Without the present one nothing is deleted.
                $isReplaced && $others->contains($current['uploadName'] ?? null) ? null : $current,
                $new,
                "submission_{$publication->submission_id}_{$publication->id}_coverImage_$locale",
                $user,
            )]]);
        }
    }

    /** The files of a version that is deleted. */
    public function delete(Publication $publication): void
    {
        $others = $this->usedByOtherVersions($publication);

        foreach ($publication->cover_image as $cover) {
            if (! $others->contains($cover['uploadName'] ?? null)) {
                $this->files->delete($publication->submission->journal, $cover);
            }
        }
    }

    /** @param array<string, mixed> $cover */
    public function deleteFile(Journal $journal, array $cover): void
    {
        $this->files->delete($journal, $cover);
    }

    /** @return Localized for the API */
    public function describe(Publication $publication): Localized
    {
        return $publication->cover_image->map(fn (array $cover) => $this->files->describe($publication->submission->journal, $cover));
    }

    /** @return Collection<int, string> names of files */
    private function usedByOtherVersions(Publication $publication): Collection
    {
        return Publication::query()
            ->where('submission_id', $publication->submission_id)
            ->whereKeyNot($publication->id)
            ->get()
            ->flatMap(fn (Publication $other) => array_column($other->cover_image->all(), 'uploadName'));
    }
}
