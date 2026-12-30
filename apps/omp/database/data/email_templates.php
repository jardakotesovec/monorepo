<?php

use Pkp\Core\Package;

/* The emails of a press beside those of the core, see there. */

return [
    ...require Package::path('database/data/email_templates.php'),

    'EDITOR_DECISION_SEND_TO_INTERNAL' => ['mailable.decision.sendInternalReview.notifyAuthor.name', 'emails.editorDecisionSendToInternal.subject', 'emails.editorDecisionSendToInternal.body'],
];
