<?php

namespace Pkp\Core\Publications;

use Illuminate\Support\Collection;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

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
                $publication->submission->context,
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
                $this->files->delete($publication->submission->context, $cover);
            }
        }
    }

    /** @param array<string, mixed> $cover */
    public function deleteFile(Context $context, array $cover): void
    {
        $this->files->delete($context, $cover);
    }

    /** @return Localized for the API */
    public function describe(Publication $publication): Localized
    {
        return $publication->cover_image->map(fn (array $cover) => $this->files->describe($publication->submission->context, $cover));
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
