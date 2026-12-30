<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\CurrentContext;
use Throwable;

/** Puts versions online whose day has come. For applications where they wait for a date, see routes/console/due.php. */
final readonly class PublishDuePublications
{
    public function __construct(private PublishPublication $publish, private CurrentContext $current) {}

    public function handle(): void
    {
        $this->due()->orderBy('date_published')->orderBy('publication_id')->pluck('publication_id')->each($this->publish(...));
    }

    /** @return Builder<Publication> */
    private function due(): Builder
    {
        return Publication::query()
            ->where('status', PublicationStatus::Scheduled)
            ->where('date_published', '<=', today())
            ->whereHas('submission', fn (Builder $submissions) => $submissions->where('status', '!=', SubmissionStatus::Declined))
            ->whereHas('submission.context', fn (Builder $contexts) => $contexts->where('enabled', true));
    }

    /** One that cannot be published keeps no other one waiting. It is tried again the next time. */
    private function publish(int $id): void
    {
        // Somebody may have changed it while the others went online.
        $publication = $this->due()->find($id);

        try {
            $publication && $this->current->run($publication->submission->context, fn () => $this->publish->handle($publication, null));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
