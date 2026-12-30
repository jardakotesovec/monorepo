<?php

namespace WebFeed\Ojs;

use App\Queries\IssueContents;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;
use Pkp\Core\Queries\Works;
use WebFeed\WorkFeed;

/** The articles that changed last, or those of the current issue in the order of its table of contents. */
final readonly class ArticleFeed extends WorkFeed
{
    public function __construct(PluginManager $plugins, Works $works, private IssueContents $contents)
    {
        parent::__construct($plugins, $works);
    }

    protected function works(Journal $journal, PluginSettings $settings): Collection
    {
        if ($settings->get('display_items') !== 'issue') {
            return parent::works($journal, $settings);
        }

        $issue = $journal->currentIssue;

        return $issue?->published
            ? $this->contents->of($issue, scheduled: false, with: array_values(array_diff(self::WITH, ['section'])))->flatMap->articles
            : collect();
    }

    protected function changed(Journal $journal, PluginSettings $settings): ?CarbonInterface
    {
        return $settings->get('display_items') === 'issue' ? $journal->currentIssue?->date_published : null;
    }
}
