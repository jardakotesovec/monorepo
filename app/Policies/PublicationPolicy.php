<?php

namespace App\Policies;

use App\Access\JournalPermission;
use App\Access\SubmissionPermission as S;
use App\Enums\WorkflowStage;
use App\Models\Publication;
use App\Models\User;

/** One version of a submission with its contributors, references and galleys. */
final class PublicationPolicy
{
    public function view(User $user, Publication $publication): bool
    {
        return $user->can('view', $publication->submission);
    }

    /** See SubmissionPolicy::viewAuthors(). */
    public function viewAuthors(User $user, Publication $publication): bool
    {
        return $user->can('viewAuthors', $publication->submission);
    }

    /** See SubmissionPolicy::viewDetails(). */
    public function viewDetails(User $user, Publication $publication): bool
    {
        return $user->can('viewDetails', $publication->submission);
    }

    /** Metadata, contributors and references. What is online or about to be is changed by the editorial team only. */
    public function update(User $user, Publication $publication): bool
    {
        return $user->can('update', $publication->submission)
            && ($user->accessTo($publication->submission)->isEditorial() || ! $publication->status->isLocked());
    }

    /** What only the editorial team sets: issue, section, dates, pages, address, licence. */
    public function manage(User $user, Publication $publication): bool
    {
        return $user->accessTo($publication->submission)->isEditorial() && $this->update($user, $publication);
    }

    /** The JATS XML and the text of the editor. To correct them after readers got them there are new versions. */
    public function manageFullText(User $user, Publication $publication): bool
    {
        return ! $publication->isPublished() && $this->manage($user, $publication);
    }

    public function publish(User $user, Publication $publication): bool
    {
        return $user->accessTo($publication->submission)->has(S::Publish, WorkflowStage::Production);
    }

    /** Its place among the versions, e.g. "Version of Record 1.1". */
    public function number(User $user, Publication $publication): bool
    {
        return $this->publish($user, $publication) && $this->update($user, $publication);
    }

    /** As for the submission: nobody gets it back. */
    public function delete(User $user, Publication $publication): bool
    {
        return $user->accessTo($publication->submission)->has(S::Delete);
    }

    public function manageGalleys(User $user, Publication $publication): bool
    {
        return $user->accessTo($publication->submission)->has(S::ManageGalleys, WorkflowStage::Production);
    }

    /** See the article as readers will see it, assigned to it or not. Not for who reviews it without knowing the authors. */
    public function preview(User $user, Publication $publication): bool
    {
        $submission = $publication->submission;
        $access = $user->accessTo($submission);

        return ! $submission->isDraft()
            && ($access->isAuthor() || $user->accessIn($submission->context_id)->has(JournalPermission::ViewUnpublished))
            && ! $access->reviewsWith?->hidesAuthor();
    }
}
