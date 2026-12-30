<?php

use Illuminate\Support\Arr;
use Pkp\Core\Package;

/* The emails of a preprint server: those of the core, see there, without what is about reviews, copyediting and payments, and its own. */

return [
    ...Arr::except(require Package::path('database/data/email_templates.php'), [
        'REVIEWER_REGISTER', 'REVIEW_CANCEL', 'REVIEWER_UNASSIGN', 'REVIEW_REINSTATE', 'REVIEW_RESEND_REQUEST', 'REVIEW_REQUEST',
        'REVIEW_REQUEST_SUBSEQUENT', 'REVIEW_RESPONSE_OVERDUE_AUTO', 'REVIEW_CONFIRM', 'REVIEW_DECLINE', 'REVIEW_ACK',
        'REVIEW_REMIND', 'REVIEW_REMIND_AUTO', 'REVIEW_COMPLETE', 'REVIEW_EDIT', 'EDITOR_DECISION_ACCEPT',
        'EDITOR_DECISION_SEND_TO_EXTERNAL', 'EDITOR_DECISION_SEND_TO_PRODUCTION', 'EDITOR_DECISION_REVISIONS',
        'EDITOR_DECISION_RESUBMIT', 'EDITOR_DECISION_DECLINE', 'EDITOR_RECOMMENDATION', 'EDITOR_DECISION_NOTIFY_REVIEWERS',
        'EDITOR_DECISION_NEW_ROUND', 'EDITOR_DECISION_REVERT_DECLINE', 'EDITOR_DECISION_SKIP_REVIEW',
        'EDITOR_DECISION_BACK_FROM_PRODUCTION', 'EDITOR_DECISION_BACK_FROM_COPYEDITING', 'EDITOR_DECISION_BACK_TO_SUBMISSION',
        'EDITOR_DECISION_CANCEL_REVIEW_ROUND', 'REVISED_VERSION_NOTIFY', 'REQUEST_REVIEW_ROUND_AUTHOR_RESPONSE',
        'MANUAL_PAYMENT_NOTIFICATION',
    ]),

    'SUBMISSION_ACK_CAN_POST' => ['mailable.submissionAckCanPost.name', 'emails.submissionAck.subject', 'emails.submissionAckCanPost.body'],
    'POSTED_ACK' => ['mailable.postedAck.name', 'emails.postedAck.subject', 'emails.postedAck.body'],
    'POSTED_NEW_VERSION_ACK' => ['mailable.postedNewVersionAck.name', 'emails.postedNewVersionAck.subject', 'emails.postedNewVersionAck.body'],
];
