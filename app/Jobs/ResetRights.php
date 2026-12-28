<?php

namespace App\Jobs;

use App\Actions\Publications\MarkPublicationChanged;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\User;
use App\Publications\DefaultRights;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Gives all articles of a journal the copyright and licence that the journal sets now. What is online gets them at once,
 * other versions lose those of their own, so that they get what the journal sets when they are published.
 */
final class ResetRights implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    /** So that a second one is not lost if a worker dies. */
    public int $uniqueFor = 900;

    public function __construct(private readonly Journal $journal, private readonly ?User $actor) {}

    public function uniqueId(): string
    {
        return (string) $this->journal->id;
    }

    public function handle(DefaultRights $rights, MarkPublicationChanged $mark): void
    {
        Publication::query()
            ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $this->journal->id)->where('submission_progress', ''))
            ->with(['submission', 'issue', 'contributors'])
            ->chunkById(100, fn ($publications) => $publications->each(function (Publication $publication) use ($rights, $mark) {
                $publication->submission->setRelation('journal', $this->journal);
                $publication->fill($publication->isPublished() ? $rights->of($publication) : DefaultRights::NONE);

                if ($publication->isDirty()) {
                    $publication->save();
                    $mark->handle($publication, $this->actor);
                }
            }));
    }
}
