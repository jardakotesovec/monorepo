<?php

namespace App\Actions\Submissions;

use App\Actions\Concerns\LocksSubmission;
use App\Exceptions\StateConflict;
use App\Models\Submission;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/** Changes the settings of a submission itself. Language, section and the message to the editors only until it is submitted. */
final readonly class UpdateDraft
{
    use LocksSubmission;

    private const array UNTIL_SUBMITTED = ['locale', 'section_id', 'comments_for_the_editors'];

    /** @param array<string, mixed> $changes by attribute name */
    public function handle(Submission $submission, array $changes): void
    {
        DB::transaction(function () use ($submission, $changes) {
            $this->lock($submission);

            if (! $submission->isDraft() && Arr::hasAny($changes, self::UNTIL_SUBMITTED)) {
                throw new StateConflict('already_submitted', __('submission.alreadySubmitted'));
            }

            // Of the language too only what is said: the wizard asks for the texts that are missing in it.
            $submission->patch([...Arr::except($changes, 'section_id'), 'last_modified' => now()])->save();

            if (isset($changes['section_id'])) {
                $submission->currentPublication()->firstOrFail()->update(['section_id' => $changes['section_id']]);
            }
        });
    }
}
