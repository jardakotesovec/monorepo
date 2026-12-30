<?php

namespace App\Actions;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Adds or changes a chapter. A new one is the last. */
final readonly class SaveChapter
{
    public function __construct(private MarkPublicationChanged $mark) {}

    /** @param array<string, mixed> $changes by attribute name, and of the same version contributor_ids: list<int> and file_ids: list<int>, which are files of its formats */
    public function handle(Publication $publication, Chapter $chapter, array $changes, ?User $actor): Chapter
    {
        return DB::transaction(function () use ($publication, $chapter, $changes, $actor) {
            $chapter->patch(Arr::except($changes, ['contributor_ids', 'file_ids']));
            $chapter->seq ??= 1 + (float) $publication->chapters()->reorder()->max('seq');
            $chapter->publication()->associate($publication)->save();

            if (isset($changes['contributor_ids'])) {
                $chapter->setAuthors($changes['contributor_ids']);
            }

            if (isset($changes['file_ids'])) {
                $this->setFiles($chapter, $changes['file_ids']);
            }

            $this->mark->handle($publication, $actor, isMetadata: false);

            return $chapter;
        });
    }

    /**
     * A file has one chapter. What another one had before is taken from it.
     *
     * @param  list<int>  $ids
     */
    private function setFiles(Chapter $chapter, array $ids): void
    {
        foreach (PublicationFormat::filesOf($chapter->publication)->get() as $file) {
            $isChosen = in_array($file->id, $ids, true);

            if ($isChosen || $file->chapter_id === $chapter->id) {
                $file->update(['chapter_id' => $isChosen ? $chapter->id : null]);
            }
        }
    }
}
