<?php

namespace WebFeed;

use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Pkp\Core\Feeds\Feed;
use Pkp\Core\Feeds\FeedEntry;
use Pkp\Core\Feeds\FeedFormat;
use Pkp\Core\Feeds\FeedTerm;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;
use Pkp\Core\Queries\Works;
use Pkp\Core\Support\Html;

/** The works that changed last. An application can offer others instead. */
readonly class WorkFeed
{
    public const int MOST_ITEMS = 500;

    private const array TERMS = ['keywords' => 'common.keywords', 'subjects' => 'common.subjects', 'disciplines' => 'search.discipline'];

    protected const array WITH = ['submission', 'section', 'contributors.roles', 'categories', 'termRows', 'doi'];

    public function __construct(private PluginManager $plugins, private Works $works) {}

    public function __invoke(Context $context, FeedFormat $format): Response
    {
        $settings = $this->plugins->settings('web-feed', $context);
        $works = $this->works($context, $settings);

        return new Feed(
            context: $context,
            title: (string) $context->name,
            url: WebFeedPlugin::url($context)."/$format->value",
            entries: $works
                ->each(fn (Publication $work) => $work->submission->setRelation('context', $context))
                ->map(fn (Publication $work) => $this->entry($work, (bool) $settings->get('include_identifiers')))
                ->values()->all(),
            updated: $this->changed($context, $settings) ?? $works->first()?->submission->last_modified,
        )->toResponse($format);
    }

    /** @return Collection<int, Publication> */
    protected function works(Context $context, PluginSettings $settings): Collection
    {
        return $this->works->online()
            ->join('submissions', 'submissions.current_publication_id', 'publications.publication_id')
            ->where('submissions.context_id', $context->id)
            ->select('publications.*')
            ->with(self::WITH)
            ->orderByDesc('submissions.last_modified')
            ->orderByDesc('publications.publication_id')
            ->limit(min((int) $settings->get('recent_items') ?: 30, self::MOST_ITEMS))
            ->get();
    }

    /** When there was something new, null: when the first of the works changed. */
    protected function changed(Context $context, PluginSettings $settings): ?CarbonInterface
    {
        return null;
    }

    private function entry(Publication $work, bool $withTerms): FeedEntry
    {
        $terms = $this->terms($work);
        $published = $work->date_published ?? $work->created_at;

        return new FeedEntry(
            title: Html::text($work->mainTitle()),
            url: $work->url(),
            published: $published,
            updated: $work->last_modified ?? $published,
            summary: ($withTerms ? $this->describe($terms) : '').Html::clean($work->abstract->best()),
            authors: $work->contributors->map(fn (Contributor $person) => $person->name())->filter()->values()->all(),
            terms: $terms,
            copyright: filled($holder = $work->copyright_holder->best()) && filled($work->copyright_year)
                ? __('submission.copyrightStatement', ['copyrightHolder' => $holder, 'copyrightYear' => $work->copyright_year])
                : null,
            licenseUrl: $work->license_url,
            doi: $work->doi?->doi,
            pages: $work->pageRange(),
            byline: $work->authorNames(),
        );
    }

    /** @return list<FeedTerm> */
    private function terms(Publication $work): array
    {
        $names = [
            'section' => [__('section.section'), [$work->section?->name()->best()]],
            'category' => [__('category.category'), $work->categories->map(fn (Category $category) => $category->title->best())->sort()->all()],
        ];

        foreach (self::TERMS as $kind => $label) {
            $names[$kind] = [__($label), array_column((array) $work->{$kind}->best(), 'name')];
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
