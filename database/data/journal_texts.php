<?php

/*
| Texts a new journal starts with: name of the setting => key of the message.
| {$contextName}, {$contextUrl} and the like are filled in when they are stored.
*/

return [
    'author_guidelines' => 'default.contextSettings.authorGuidelines',
    'author_information' => 'default.contextSettings.forAuthors',
    'reader_information' => 'default.contextSettings.forReaders',
    'librarian_information' => 'default.contextSettings.forLibrarians',
    'submission_checklist' => 'default.contextSettings.checklist',
    'privacy_statement' => 'default.contextSettings.privacyStatement',
    'open_access_policy' => 'default.contextSettings.openAccessPolicy',
    'lockss_license' => 'default.contextSettings.lockssLicense',
    'clockss_license' => 'default.contextSettings.clockssLicense',

    // Explanations in the steps of a submission
    'begin_submission_help' => 'default.submission.step.beforeYouBegin',
    'upload_files_help' => 'default.submission.step.uploadFiles',
    'contributors_help' => 'default.submission.step.contributors',
    'details_help' => 'default.submission.step.details',
    'for_the_editors_help' => 'default.submission.step.forTheEditors',
    'review_help' => 'default.submission.step.review',
    'reviewer_suggestions_help' => 'default.submission.step.reviewerSuggestions',

    // The only one that is not localized. It keeps the placeholders, because emails fill them in.
    'email_signature' => 'default.contextSettings.emailSignature',
];
