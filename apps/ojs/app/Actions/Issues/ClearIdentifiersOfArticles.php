<?php

namespace App\Actions\Issues;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Identifiers\ClearIdentifiers;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;

/** Takes an identifier away from all versions of the articles that are in an issue, and from their galleys. The issue keeps its own. */
final readonly class ClearIdentifiersOfArticles
{
    public function __construct(private ClearIdentifiers $clear) {}

    public function handle(PublicIdentifier $identifier, Issue $issue): void
    {
        $submissions = Publication::query()->where('issue_id', $issue->id)->select('submission_id');

        DB::transaction(function () use ($identifier, $submissions) {
            $this->clear->from($identifier, Publication::query()->whereIn('publications.submission_id', $submissions));
            $this->clear->from($identifier, Galley::query()
                ->whereHas('publication', fn (Builder $publications) => $publications->whereIn('publications.submission_id', $submissions)));
        });
    }
}
