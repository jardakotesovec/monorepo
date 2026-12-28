<?php

namespace WebFeed;

use App\Feeds\Feed;
use App\Feeds\FeedEntry;
use App\Feeds\FeedFormat;
use App\Feeds\FeedTerm;
use App\Models\Category;
use App\Models\Contributor;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Plugins\PluginManager;
use App\Queries\Articles;
use App\Queries\IssueContents;
use App\Support\Html;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** The articles that changed last, or those of the current issue. */
final readonly class ArticleFeed
{
    public const int MOST_ITEMS = 500;

    private const array TERMS = ['keywords' => 'common.keywords', 'subjects' => 'common.subjects', 'disciplines' => 'search.discipline'];

    private const array WITH = ['submission', 'section', 'contributors.roles', 'categories', 'termRows', 'doi'];

    public function __construct(private PluginManager $plugins, private Articles $articles, private IssueContents $contents) {}

    public function __invoke(Journal $journal, FeedFormat $format): Response
    {
        $settings = $this->plugins->settings('web-feed', $journal);
        $isIssue = $settings->get('display_items') === 'issue';
        $issue = $isIssue ? $journal->currentIssue : null;

        $articles = match (true) {
            ! $isIssue => $this->changedLast($journal, (int) $settings->get('recent_items') ?: 30),
            $issue !== null && $issue->published => $this->ofIssue($issue),
            default => collect(),
        };

        return new Feed(
            journal: $journal,
            title: (string) $journal->name,
            url: WebFeedPlugin::url($journal)."/$format->value",
            entries: $articles
                ->each(fn (Publication $article) => $article->submission->setRelation('journal', $journal))
                ->map(fn (Publication $article) => $this->entry($article, (bool) $settings->get('include_identifiers')))
                ->values()->all(),
            updated: $issue?->date_published,
        )->toResponse($format);
    }

    /** @return Collection<int, Publication> */
    private function changedLast(Journal $journal, int $count): Collection
    {
        return $this->articles->online()
            ->join('submissions', 'submissions.current_publication_id', 'publications.publication_id')
            ->where('submissions.context_id', $journal->id)
            ->select('publications.*')
            ->with(self::WITH)
            ->orderByDesc('submissions.last_modified')
            ->orderByDesc('publications.publication_id')
            ->limit(min($count, self::MOST_ITEMS))
            ->get();
    }

    /** @return Collection<int, Publication> in the order of the table of contents */
    private function ofIssue(Issue $issue): Collection
    {
        return $this->contents->of($issue, scheduled: false, with: array_values(array_diff(self::WITH, ['section'])))->flatMap->articles;
    }

    private function entry(Publication $article, bool $withTerms): FeedEntry
    {
        $terms = $this->terms($article);
        $published = $article->date_published ?? $article->created_at;

        return new FeedEntry(
            title: Html::text($article->mainTitle()),
            url: $article->url(),
            published: $published,
            updated: $article->last_modified ?? $published,
            summary: ($withTerms ? $this->describe($terms) : '').Html::clean($article->abstract->best()),
            authors: $article->contributors->map(fn (Contributor $person) => $person->name())->filter()->values()->all(),
            terms: $terms,
            copyright: filled($holder = $article->copyright_holder->best()) && filled($article->copyright_year)
                ? __('submission.copyrightStatement', ['copyrightHolder' => $holder, 'copyrightYear' => $article->copyright_year])
                : null,
            licenseUrl: $article->license_url,
            doi: $article->doi?->doi,
            pages: $article->pageRange(),
            byline: $article->authorNames(),
        );
    }

    /** @return list<FeedTerm> */
    private function terms(Publication $article): array
    {
        $names = [
            'section' => [__('section.section'), [$article->section?->title->best()]],
            'category' => [__('category.category'), $article->categories->map(fn (Category $category) => $category->title->best())->all()],
        ];

        foreach (self::TERMS as $kind => $label) {
            $names[$kind] = [__($label), array_column((array) $article->{$kind}->best(), 'name')];
        }

        $terms = [];

        foreach ($names as $kind => [$label, $values]) {
            foreach (array_filter($values, filled(...)) as $name) {
                $terms[] = new FeedTerm($kind, $label, Html::text($name));
            }
        }

        return $terms;
    }

    /**
     * For programs that show nothing but the text.
     *
     * @param  list<FeedTerm>  $terms
     */
    private function describe(array $terms): string
    {
        $lines = collect($terms)->groupBy('label')
            ->map(fn (Collection $terms, string $label) => e("$label: ".$terms->pluck('name')->implode(', ')));

        return $lines->isEmpty() ? '' : '<p>'.$lines->implode('<br>').'</p>';
    }
}
