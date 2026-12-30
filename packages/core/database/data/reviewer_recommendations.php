<?php

use Pkp\Core\Enums\RecommendationType as Type;

/* What reviewers can recommend in a new context: key of the title => meaning. */

return [
    'reviewer.article.decision.accept' => Type::Approved,
    'reviewer.article.decision.pendingRevisions' => Type::RevisionsRequested,
    'reviewer.article.decision.resubmitHere' => Type::RevisionsRequested,
    'reviewer.article.decision.resubmitElsewhere' => Type::RevisionsRequested,
    'reviewer.article.decision.decline' => Type::NotApproved,
    'reviewer.article.decision.seeComments' => Type::WithComments,
];
