<?php

namespace App\Sitemap;

use App\Queries\IssueList;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Sitemap\SitemapSource;

/** The issues of a journal, and how to subscribe to it. */
final readonly class IssuesInSitemap implements SitemapSource
{
    public function __construct(private IssueList $issues) {}

    public function paths(Journal $journal): iterable
    {
        $issues = $this->issues->of($journal, published: true)->get();

        if ($journal->publishing_mode === PublishingMode::Subscription) {
            yield 'about/subscriptions' => null;
        }

        if ($issues->isNotEmpty()) {
            yield 'issue/archive' => null;
        }

        foreach ($issues as $issue) {
            yield "issue/view/{$issue->urlId()}" => $issue->last_modified;
        }
    }
}
