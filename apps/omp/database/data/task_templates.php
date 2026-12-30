<?php

use Pkp\Core\Enums\WorkflowStage as Stage;
use Pkp\Core\Package;

/* Discussions that editors can start from, beside those of the core, see there. */

return [
    ...require Package::path('database/data/task_templates.php'),

    'DISCUSSION_NOTIFICATION_INTERNAL_REVIEW' => [Stage::InternalReview, 'mailable.discussionInternalReview.name', 'emails.discussion.body'],
    'INDEX_REQUEST' => [Stage::Production, 'mailable.indexRequest.name', 'emails.indexRequest.body'],
    'INDEX_COMPLETE' => [Stage::Production, 'mailable.indexComplete.name', 'emails.indexComplete.body'],
];
