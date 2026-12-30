<?php

use Pkp\Core\Enums\WorkflowStage as Stage;

/* Discussions that moderators can start from. Those of the core are for stages that a server does not have. */

return [
    'DISCUSSION_NOTIFICATION_PRODUCTION' => [Stage::Production, 'mailable.discussionProduction.name', 'emails.discussion.body'],
    'EDITOR_ASSIGN_PRODUCTION' => [Stage::Production, 'mailable.editorAssignedManual.name', 'emails.editorAssign.body'],
];
