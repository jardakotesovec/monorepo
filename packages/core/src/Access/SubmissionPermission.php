<?php

namespace Pkp\Core\Access;

/**
 * What a user may do with one submission. Granted in PermissionMatrix to the
 * role a user is assigned with, for the stages of that role.
 */
enum SubmissionPermission: string
{
    case View = 'view';

    /** The editorial side of a submission, as opposed to the author's. */
    case ViewWorkflow = 'viewWorkflow';

    case ViewActivityLog = 'viewActivityLog';

    /** Fill in and hand in a draft. What is changed in it needs EditMetadata as well. */
    case Submit = 'submit';

    /** Title, contributors, references and everything else that describes the publication. */
    case EditMetadata = 'editMetadata';

    /** Publish, unpublish, create and delete versions. */
    case Publish = 'publish';

    case ManageGalleys = 'manageGalleys';

    /** Decide on the submission, e.g. accept or decline. */
    case Decide = 'decide';

    /** Recommend a decision to the deciding editor. Comes in place of Decide with an assignment to recommend only. */
    case Recommend = 'recommend';

    /** Invite reviewers and follow their reviews. */
    case ManageReviews = 'manageReviews';

    /** Correct a review, answer an invitation or set a recommendation for a reviewer. */
    case EditReviews = 'editReviews';

    /** See who reviews, even if the review is anonymous. */
    case ViewReviewerIdentity = 'viewReviewerIdentity';

    /** See who wrote the submission, even if the review is double anonymous. */
    case ViewAuthorIdentity = 'viewAuthorIdentity';

    case ViewParticipants = 'viewParticipants';

    case ManageParticipants = 'manageParticipants';

    case ManageFiles = 'manageFiles';

    case ManageLibrary = 'manageLibrary';

    /** Start discussions and tasks, and take part in those one was added to. */
    case Discuss = 'discuss';

    /** Read and manage discussions and tasks without being part of them. */
    case ManageDiscussions = 'manageDiscussions';

    /** Notes of the editorial team. */
    case ManageNotes = 'manageNotes';

    case Delete = 'delete';
}
