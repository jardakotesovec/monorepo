<?php

namespace App\Actions;

use App\Models\Chapter;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** Its files stay in their publication formats, where they belong to the whole book then. */
final readonly class DeleteChapter
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function handle(Chapter $chapter, ?User $actor): void
    {
        DB::transaction(function () use ($chapter, $actor) {
            $chapter->publication->submission->files()
                ->get()
                ->filter(fn (SubmissionFile $file) => $file->chapter_id === $chapter->id)
                ->each(fn (SubmissionFile $file) => $file->update(['chapter_id' => null]));
            $chapter->delete();
            $this->mark->handle($chapter->publication, $actor, isMetadata: false);
        });
    }
}
