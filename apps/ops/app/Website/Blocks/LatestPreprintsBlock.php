<?php

namespace App\Website\Blocks;

use App\Queries\Preprints;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Site;

/** What was posted last. */
final readonly class LatestPreprintsBlock implements HomepageBlock
{
    private const int PREPRINTS = 10;

    public function __construct(private Preprints $preprints) {}

    public function key(): string
    {
        return 'homepage-blocks.latest-preprints';
    }

    public function title(): string
    {
        return __('index.latestPreprints');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.latest-preprints';
    }

    public function isFor(Server|Site $owner): bool
    {
        return $owner instanceof Server;
    }

    public function data(Server|Site $owner): ?array
    {
        $preprints = $this->preprints->latest($owner)->limit(self::PREPRINTS)->get();

        return $preprints->isEmpty() ? null : ['preprints' => $preprints];
    }
}
