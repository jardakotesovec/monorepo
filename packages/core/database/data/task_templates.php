<?php

use Pkp\Core\Enums\WorkflowStage as Stage;

/*
| Discussions that editors can start from, by key: the stage and the messages
| for title and text.
*/

return [
    'DISCUSSION_NOTIFICATION_SUBMISSION' => [Stage::Submission, 'mailable.discussionSubmission.name', 'emails.discussion.body'],
    'DISCUSSION_NOTIFICATION_REVIEW' => [Stage::Review, 'mailable.discussionReview.name', 'emails.discussion.body'],
    'DISCUSSION_NOTIFICATION_COPYEDITING' => [Stage::Copyediting, 'mailable.discussionCopyediting.name', 'emails.discussion.body'],
    'DISCUSSION_NOTIFICATION_PRODUCTION' => [Stage::Production, 'mailable.discussionProduction.name', 'emails.discussion.body'],
    'COPYEDIT_REQUEST' => [Stage::Copyediting, 'mailable.copyeditRequest.name', 'emails.copyeditRequest.body'],
    'EDITOR_ASSIGN_SUBMISSION' => [Stage::Submission, 'mailable.editorAssignedManual.name', 'emails.editorAssign.body'],
    'EDITOR_ASSIGN_REVIEW' => [Stage::Review, 'mailable.editorAssignedManual.name', 'emails.editorAssignReview.body'],
    'EDITOR_ASSIGN_PRODUCTION' => [Stage::Production, 'mailable.editorAssignedManual.name', 'emails.editorAssignProduction.body'],
    'LAYOUT_REQUEST' => [Stage::Production, 'mailable.layoutRequest.name', 'emails.layoutRequest.body'],
    'LAYOUT_COMPLETE' => [Stage::Production, 'mailable.layoutComplete.name', 'emails.layoutComplete.body'],
];
