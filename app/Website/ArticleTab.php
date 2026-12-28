<?php

namespace App\Website;

/** One of the tabs on the page of an article, `?section=…` in its address. */
enum ArticleTab: string
{
    case Article = 'article';
    case PeerReview = 'peer-review';
    case Comments = 'comments';
    case Metrics = 'metrics';
    case Metadata = 'metadata';

    public function label(): string
    {
        return __(match ($this) {
            self::Article => 'article.article',
            self::PeerReview => 'submission.peerReview',
            self::Comments => 'manager.userComment.comments',
            self::Metrics => 'plugins.themes.eidos.metrics',
            self::Metadata => 'submission.informationCenter.metadata',
        });
    }
}
