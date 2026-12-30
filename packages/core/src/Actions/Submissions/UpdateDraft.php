<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;

/** Changes the settings of a submission itself. What was chosen at the start and the message to the editors only until it is submitted. */
final readonly class UpdateDraft
{
    use LocksSubmission;

    private const array UNTIL_SUBMITTED = ['locale', 'section_id', 'comments_for_the_editors'];

    /**
     * @param  array<string, mixed>  $changes  by attribute name
     * @param  array<string, mixed>  $answers  to the questions of the application, see StartQuestions
     */
    public function handle(Submission $submission, array $changes, array $answers = []): void
    {
        DB::transaction(function () use ($submission, $changes, $answers) {
            $this->lock($submission);

            if (! $submission->isDraft() && ($answers !== [] || Arr::hasAny($changes, self::UNTIL_SUBMITTED))) {
                throw new StateConflict('already_submitted', __('submission.alreadySubmitted'));
            }

            // Of the language too only what is said: the wizard asks for the texts that are missing in it.
            $submission->patch([...Arr::except($changes, 'section_id'), ...$answers, 'last_modified' => now()])->save();

            if (array_key_exists('section_id', $changes)) {
                $submission->currentPublication()->firstOrFail()->update([Section::keyName() => $changes['section_id']]);
            }
        });
    }
}
