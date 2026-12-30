<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** What may be done with a submission as a whole. Whether it is possible at the moment is for the actions to say. */
final class SubmissionPolicy
{
    /** Everybody who can visit the context can write for it. StartOptions says whether it takes articles. */
    public function create(User $user, Context $context): bool
    {
        return $user->can('view', $context);
    }

    public function view(User $user, Submission $submission): bool
    {
        return ! $user->accessTo($submission)->isNone();
    }

    /** Fill in, change and submit a draft. For what was submitted see PublicationPolicy. */
    public function update(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(S::EditMetadata)
            && $this->takesPart($user, $submission)
            && (! $submission->isDraft() || $access->has(S::Submit));
    }

    /** The way there. Afterwards they are told that it was submitted, also authors who cannot change it any more. */
    public function submit(User $user, Submission $submission): bool
    {
        return $submission->isDraft() ? $this->update($user, $submission) : $user->accessTo($submission)->has(S::Submit);
    }

    /** Authors can throw away what they have not submitted. */
    public function delete(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::Delete)
            || ($submission->isDraft() && $user->accessTo($submission)->isAuthor(WorkflowStage::first()));
    }

    /** The language it was written in. */
    public function changeLanguage(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->isEditorial() && $this->update($user, $submission);
    }

    public function viewWorkflow(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ViewWorkflow);
    }

    /** The page on which authors see how far their submission is. */
    public function follow(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->isAuthor();
    }

    public function viewActivityLog(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ViewActivityLog);
    }

    /** Names, affiliations and everything else that could tell who wrote it. */
    public function viewAuthors(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ViewAuthorIdentity);
    }

    /** The complete record. Reviewers get what an abstract page would tell without names. */
    public function viewDetails(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ViewAuthorIdentity) && $this->takesPart($user, $submission);
    }

    /** As its author, or as an editor or assistant in the stage it is in now. When it is done, with all who worked on it. */
    private function takesPart(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->isAuthor()
            || $access->has(S::ViewWorkflow, $submission->stage_id === WorkflowStage::Done ? null : $submission->stage_id);
    }

    /** Funders are the same for all versions. */
    public function updateFunders(User $user, Submission $submission): bool
    {
        return $this->update($user, $submission)
            && ($user->accessTo($submission)->isEditorial() || ! $submission->currentPublication?->status->isLocked());
    }

    /** Whether the publication fee was paid. Nobody decides that for their own article. */
    public function managePublicationFee(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(S::Decide) && ! $access->isAuthor();
    }

    public function createVersion(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::Publish, WorkflowStage::Production);
    }

    /** Put the text of a file into the editor of a version: one that readers do not have yet, or a new one. */
    public function sendToEditor(User $user, Submission $submission): bool
    {
        return $this->update($user, $submission)
            && $user->accessTo($submission)->has(S::ViewWorkflow, WorkflowStage::Production)
            && ($this->createVersion($user, $submission) || $submission->publications->contains(
                fn (Publication $version) => $user->can('manageFullText', $version->setRelation('submission', $submission)),
            ));
    }
}
