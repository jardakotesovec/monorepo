<?php

namespace App\Website\Blocks\Homepage;

use App\Queries\Articles;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\CategoryList;

/** What was published last in each of the main categories. */
final readonly class LatestArticlesByCategoryBlock implements HomepageBlock
{
    private const int ARTICLES = 3;

    public function __construct(private Articles $articles, private CategoryList $categories) {}

    public function key(): string
    {
        return 'homepage-blocks.latest-articles-by-category';
    }

    public function title(): string
    {
        return __('submissions.published.latestByCategory');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.latest-articles-by-category';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Journal;
    }

    public function data(Journal|Site $owner): ?array
    {
        $categories = $this->categories->main($owner);

        if ($categories->isEmpty() || $owner->publishing_mode === PublishingMode::None) {
            return null;
        }

        $chosen = $this->newestIn($categories->modelKeys());
        $articles = Publication::query()
            ->whereKey($chosen->pluck('publication_id')->unique()->all())
            ->with('submission')
            ->get()
            ->each(fn (Publication $article) => $article->submission->setRelation('context', $owner))
            ->keyBy('publication_id');

        return [
            'browseUrl' => url("$owner->path/issue/archive"),
            'groups' => $categories->map(fn (Category $category) => [
                'category' => $category,
                'articles' => $chosen->where('category_id', $category->id)->map(fn (object $row) => $articles[$row->publication_id])->values(),
            ]),
        ];
    }

    /**
     * @param  list<int>  $categories
     * @return Collection<int, \stdClass> rows of category_id and publication_id, the newest first
     */
    private function newestIn(array $categories): Collection
    {
        $order = 'publications.date_published desc, publications.publication_id desc';

        $ranked = $this->articles->online()
            ->join('publication_categories as in_category', 'in_category.publication_id', '=', 'publications.publication_id')
            ->whereIn('in_category.category_id', $categories)
            ->select('in_category.category_id', 'publications.publication_id')
            ->selectRaw("row_number() over (partition by in_category.category_id order by $order) as place");

        return DB::query()->fromSub($ranked, 'ranked')->where('place', '<=', self::ARTICLES)->orderBy('place')->get();
    }
}
