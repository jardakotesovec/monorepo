<?php

namespace App\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Blocks\Homepage\ContextsBlock;

/** All journals of the site, with a link to the current issue of those that have one. */
final readonly class JournalsBlock implements HomepageBlock
{
    public function __construct(private ContextsBlock $contexts, private CurrentIssue $current) {}

    public function key(): string
    {
        return $this->contexts->key();
    }

    public function title(): string
    {
        return __('search.allJournals');
    }

    public function view(): string
    {
        return $this->contexts->view();
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $this->contexts->isFor($owner);
    }

    public function data(Journal|Site $owner): array
    {
        $data = $this->contexts->data($owner);

        return [
            ...$data,
            'withIssue' => $data['contexts']->load('currentIssue')->filter(fn (Journal $journal) => $this->current->of($journal) !== null)->modelKeys(),
        ];
    }
}
