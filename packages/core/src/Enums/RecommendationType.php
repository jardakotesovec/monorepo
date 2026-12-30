<?php

namespace Pkp\Core\Enums;

/** What a reviewer recommendation means to machines, whatever the context calls it. Stored in reviewer_recommendations.type. */
enum RecommendationType: int
{
    case Approved = 1;
    case NotApproved = 2;
    case RevisionsRequested = 3;
    case WithComments = 4;

    public function label(): string
    {
        return __(match ($this) {
            self::Approved => 'manager.reviewerRecommendations.type.approved',
            self::NotApproved => 'manager.reviewerRecommendations.type.notApproved',
            self::RevisionsRequested => 'manager.reviewerRecommendations.type.revisionsRequested',
            self::WithComments => 'manager.reviewerRecommendations.type.withComments',
        });
    }
}
