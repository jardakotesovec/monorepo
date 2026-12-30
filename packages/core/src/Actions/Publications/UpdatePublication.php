<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Submissions\UpdateCurrentPublication;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\CoverImages;

/** Changes the metadata of a version. */
final readonly class UpdatePublication
{
    use LocksSubmission;

    /** Everything else is an attribute of the publication. */
    private const array OTHERS = ['cover_image', 'category_ids', 'review_round_ids', 'version'];

    public function __construct(
        private CoverImages $covers,
        private MarkPublicationChanged $mark,
        private NumberVersion $number,
        private UpdateCurrentPublication $updateCurrent,
    ) {}

    /** @param array<string, mixed> $changes by attribute name, localized values are merged. Also those of OTHERS */
    public function handle(Publication $publication, array $changes, User $actor): void
    {
        DB::transaction(function () use ($publication, $changes, $actor) {
            // So that nothing slips in while somebody publishes.
            $submission = $this->lockVersions($publication);
            $publication->patch(Arr::except($changes, self::OTHERS));

            if (array_key_exists('cover_image', $changes)) {
                $this->covers->set($publication, $changes['cover_image'], $actor);
            }

            if ($publication->isDirty('url_path')) {
                $this->ensurePathIsFree($publication, $submission->context);
            }

            if (isset($changes['version'])) {
                $this->number->fill($publication, $submission, $changes['version']['stage'], $changes['version']['isMinor']);
            }

            $isChanged = $publication->isDirty();
            $isNumbered = $publication->isDirty(['version_stage', 'version_major', 'version_minor']);
            $publication->save();

            if ($isNumbered) {
                $this->updateCurrent->handle($submission);
            }

            if (isset($changes['category_ids']) && array_filter($publication->categories()->sync($changes['category_ids']))) {
                $isChanged = true;
            }

            if (isset($changes['review_round_ids'])) {
                $submission->reviewRounds()->where('publication_id', $publication->id)
                    ->whereKeyNot($changes['review_round_ids'])->update(['publication_id' => null]);
                $submission->reviewRounds()->whereKey($changes['review_round_ids'])->update(['publication_id' => $publication->id]);
            }

            if ($isChanged) {
                $this->mark->handle($publication, $actor);
            }
        });
    }

    /** All versions of an article can have the same path. */
    private function ensurePathIsFree(Publication $publication, Context $context): void
    {
        if (blank($publication->url_path)) {
            $publication->url_path = null;

            return;
        }

        // There is no unique index, so one after the other.
        Context::lockRow($context->id);

        $isTaken = Publication::query()
            ->where('url_path', $publication->url_path)
            ->where('submission_id', '<>', $publication->submission_id)
            ->whereRelation('submission', 'context_id', $context->id)
            ->exists();

        if ($isTaken) {
            throw ValidationException::withMessages(['urlPath' => __('publication.urlPath.duplicate')]);
        }
    }
}
