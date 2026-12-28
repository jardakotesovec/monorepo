<?php

namespace App\Actions\Files;

use App\Models\Galley;
use App\Models\SubmissionFile;

/**
 * Galleys of several versions can share one file. Before it is replaced or
 * deleted, all but the newest version get a copy, so that they stay as they are.
 */
final readonly class SeparateSharedGalleys
{
    public function handle(SubmissionFile $file): void
    {
        $galleys = $file->galleys()->orderByDesc('publication_id')->orderByDesc('galley_id')->get();

        if ($galleys->count() < 2) {
            return;
        }

        $file->owner()->associate($galleys->shift())->save();
        $galleys->each(fn (Galley $galley) => $galley->update(['submission_file_id' => $this->copy($file, $galley)->id]));
    }

    private function copy(SubmissionFile $file, Galley|SubmissionFile $owner): SubmissionFile
    {
        $copy = $file->replicate();
        $copy->owner()->associate($owner)->save();

        foreach ($file->dependentFiles()->get() as $dependent) {
            $this->copy($dependent, $copy);
        }

        return $copy;
    }
}
