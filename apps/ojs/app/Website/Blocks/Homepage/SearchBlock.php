<?php

namespace App\Website\Blocks\Homepage;

use App\Queries\Articles;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;

/** A field for the search in all articles. */
final readonly class SearchBlock implements HomepageBlock
{
    public function __construct(private Articles $articles) {}

    public function key(): string
    {
        return 'homepage-blocks.search';
    }

    public function title(): string
    {
        return __('common.search');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.search';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): array
    {
        $count = $this->articles->online()
            ->whereHas('submission', fn (Builder $submission) => $owner instanceof Journal
                ? $submission->where('context_id', $owner->id)
                : $submission->whereHas('context', fn (Builder $journal) => $journal->openToEverybody()))
            ->count();

        return [
            'searchUrl' => url(($owner->path ?? 'index').'/search'),
            'atLeast' => self::roundedDown($count),
        ];
    }

    /** For "more than 1,000 articles": the number with its first digit only, and less than it. Null if there are too few to say so. */
    public static function roundedDown(int $count): ?int
    {
        if ($count <= 10) {
            return null;
        }

        $unit = 10 ** (strlen((string) ($count - 1)) - 1);

        return intdiv($count - 1, $unit) * $unit;
    }
}
