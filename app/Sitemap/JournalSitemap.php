<?php

namespace App\Sitemap;

use App\Enums\NavigationMenuItemType;
use App\Enums\PublishingMode;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Models\Publication;
use App\Payments\Access;
use App\Queries\AnnouncementList;
use App\Queries\Articles;
use App\Queries\IssueList;
use App\Routing\UrlGenerator;
use App\Website\PrivacyStatement;
use Generator;
use Illuminate\Database\Eloquent\Builder;

/**
 * All pages of a journal that search engines should know, in every language:
 * what a guest can read, and at the address that the page itself says is its own.
 */
final readonly class JournalSitemap
{
    /** With files and languages there are several addresses for each. A sitemap can have 50 000. */
    public const int ARTICLES_IN_PART = 1000;

    private const string PDF = 'application/pdf';

    public function __construct(
        private UrlGenerator $urls,
        private Articles $articles,
        private IssueList $issues,
        private AnnouncementList $announcements,
        private Access $access,
    ) {}

    /** For people who are not signed in there is nothing in the others. */
    public static function includes(Journal $journal): bool
    {
        return $journal->enabled && ! $journal->restrict_site_access;
    }

    /**
     * The addresses of its files: a single one, or one with the pages and more with the articles.
     *
     * @return list<string>
     */
    public function parts(Journal $journal): array
    {
        $url = $this->urls->forAnyLanguage(fn () => url("$journal->path/sitemap"));
        $count = $this->hasContent($journal) ? (int) ceil($this->articlesOf($journal)->count() / self::ARTICLES_IN_PART) : 0;

        return $count < 2 ? [$url] : ["$url/pages", ...array_map(fn (int $part) => "$url/$part", range(1, $count))];
    }

    /** @return Generator<SitemapPage> all but the articles */
    public function pages(Journal $journal): Generator
    {
        foreach ($this->paths($journal) as $path) {
            yield from $this->inAllLanguages($journal, fn () => url(rtrim("$journal->path/$path", '/')));
        }

        if ($journal->enable_announcements) {
            foreach ($this->announcements->forReaders($journal)->get() as $announcement) {
                $announcement->setRelation('journal', $journal);
                yield from $this->inAllLanguages($journal, $announcement->url(...), $announcement);
            }
        }

        if (! $this->hasContent($journal)) {
            return;
        }

        foreach ($this->issues->of($journal, published: true)->get() as $issue) {
            $issue->setRelation('journal', $journal);
            yield from $this->inAllLanguages($journal, $issue->url(...), $issue);
        }

        foreach ($journal->categories()->orderBy('category_id')->get() as $category) {
            $category->setRelation('journal', $journal);
            yield from $this->inAllLanguages($journal, $category->url(...), $category);
        }
    }

    /**
     * @param  int  $part  from 1
     * @return Generator<SitemapPage> articles with their PDF files, as far as everybody can read them
     */
    public function articles(Journal $journal, int $part): Generator
    {
        if (! $this->hasContent($journal)) {
            return;
        }

        $articles = $this->articlesOf($journal)
            ->with(['submission', 'issue', 'galleys.submissionFile' => ['file', 'genre']])
            ->orderBy('publications.publication_id')
            ->forPage($part, self::ARTICLES_IN_PART)
            ->get()
            ->each(fn (Publication $article) => $article->submission->setRelation('journal', $journal));
        $reader = $this->access->reader($journal, null, null)->prepare($articles);

        foreach ($articles as $article) {
            yield from $this->inAllLanguages($journal, $article->url(...), $article);

            foreach ($reader->toArticle($article)->granted ? $article->galleys->filter($this->isPdf(...)) : [] as $galley) {
                yield new SitemapPage($this->urls->forAnyLanguage($galley->downloadUrl(...)), $article->last_modified);
            }
        }
    }

    /** @return Builder<Publication> */
    private function articlesOf(Journal $journal): Builder
    {
        return $this->articles->online()->whereRelation('submission', 'context_id', $journal->id);
    }

    private function isPdf(Galley $galley): bool
    {
        return $galley->isListed() && ! $galley->isRemote() && $galley->submissionFile?->file?->mimetype === self::PDF;
    }

    private function hasContent(Journal $journal): bool
    {
        return $journal->publishing_mode !== PublishingMode::None;
    }

    /** @return list<string> below the address of the journal, only those that have something to show */
    private function paths(Journal $journal): array
    {
        $privacy = PrivacyStatement::of($journal);
        $custom = NavigationMenuItem::query()->ofOwner($journal)
            ->where('type', NavigationMenuItemType::Custom->value)
            ->whereNotNull('path')->where('path', '!=', '')
            ->orderBy('navigation_menu_item_id')
            ->pluck('path');

        return array_values(array_unique([
            '', 'about/submissions', 'about/contact', 'about/editorialMasthead', 'about/aboutThisPublishingSystem',
            ...array_keys(array_filter([
                'about' => ! $journal->about->isEmpty(),
                'about/editorialHistory' => $journal->enable_enrollment_masthead,
                'about/privacy' => ! $privacy->isEmpty(),
                'about/subscriptions' => $journal->publishing_mode === PublishingMode::Subscription,
                'information/readers' => ! $journal->reader_information->isEmpty(),
                'information/authors' => ! $journal->author_information->isEmpty(),
                'information/librarians' => ! $journal->librarian_information->isEmpty(),
                'information/competingInterestGuidelines' => ! $journal->competing_interests->isEmpty(),
                'announcement' => $journal->enable_announcements,
                'issue/archive' => $this->hasContent($journal) && $this->issues->of($journal, published: true)->exists(),
                'search' => $this->hasContent($journal),
            ])),
            ...$custom->map(fn (string $path) => trim($path, '/')),
        ]));
    }

    /**
     * @param  callable(): string  $url
     * @return Generator<SitemapPage>
     */
    private function inAllLanguages(Journal $journal, callable $url, Announcement|Category|Issue|Publication|null $about = null): Generator
    {
        $changed = match (true) {
            $about instanceof Announcement => $about->date_posted,
            $about instanceof Issue, $about instanceof Publication => $about->last_modified,
            default => null,
        };

        foreach ($journal->locales() as $locale) {
            yield new SitemapPage($this->urls->inLanguage($locale, $url(...)), $changed);
        }
    }
}
