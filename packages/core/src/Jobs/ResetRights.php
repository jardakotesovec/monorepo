<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\DefaultRights;
use Pkp\Core\Publications\Release;

/**
 * Gives all articles of a context the copyright and licence that the context sets now. What is online gets them at once,
 * other versions lose those of their own, so that they get what the context sets when they are published.
 */
final class ResetRights implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    /** So that a second one is not lost if a worker dies. */
    public int $uniqueFor = 900;

    public function __construct(private readonly Context $context, private readonly ?User $actor) {}

    public function uniqueId(): string
    {
        return (string) $this->context->id;
    }

    public function handle(DefaultRights $rights, MarkPublicationChanged $mark, Release $release): void
    {
        Publication::query()
            ->whereHas('submission', fn ($submissions) => $submissions->where('context_id', $this->context->id)->where('submission_progress', ''))
            ->with(['submission', 'contributors', ...$release->relations()])
            ->chunkById(100, fn ($publications) => $publications->each(function (Publication $publication) use ($rights, $mark) {
                $publication->submission->setRelation('context', $this->context);
                $publication->fill($publication->isPublished() ? $rights->of($publication) : DefaultRights::NONE);

                if ($publication->isDirty()) {
                    $publication->save();
                    $mark->handle($publication, $this->actor);
                }
            }));
    }
}
