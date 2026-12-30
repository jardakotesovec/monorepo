<?php

namespace Pkp\Core\Sitemap;

use Carbon\CarbonInterface;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Queries\AnnouncementList;
use Pkp\Core\Queries\Works;
use Pkp\Core\Routing\UrlGenerator;
use Pkp\Core\Website\PrivacyStatement;

/**
 * All pages of a context that search engines should know, in every language:
 * what a guest can read, and at the address that the page itself says is its own.
 */
final readonly class ContextSitemap
{
    /** With files and languages there are several addresses for each. A sitemap can have 50 000. */
    public const int WORKS_IN_PART = 1000;

    private const string PDF = 'application/pdf';

    public function __construct(
        private UrlGenerator $urls,
        private Works $works,
        private WorkFiles $files,
        private AnnouncementList $announcements,
        private SitemapSource $source,
    ) {}

    /** For people who are not signed in there is nothing in the others. */
    public static function includes(Context $context): bool
    {
        return $context->enabled && ! $context->restrict_site_access;
    }

    /**
     * The addresses of its files: a single one, or one with the pages and more with the works.
     *
     * @return list<string>
     */
    public function parts(Context $context): array
    {
        $url = $this->urls->forAnyLanguage(fn () => url("$context->path/sitemap"));
        $count = $this->hasContent($context) ? (int) ceil($this->worksOf($context)->count() / self::WORKS_IN_PART) : 0;

        return $count < 2 ? [$url] : ["$url/pages", ...array_map(fn (int $part) => "$url/$part", range(1, $count))];
    }

    /** @return Generator<SitemapPage> all but the works */
    public function pages(Context $context): Generator
    {
        foreach ($this->paths($context) as $path => $changed) {
            yield from $this->inAllLanguages($context, fn () => url(rtrim("$context->path/$path", '/')), $changed);
        }

        if ($this->hasContent($context)) {
            foreach ($context->categories()->orderBy('category_id')->get() as $category) {
                yield from $this->inAllLanguages($context, $category->setRelation('context', $context)->url(...), null);
            }
        }
    }

    /**
     * @param  int  $part  from 1
     * @return Generator<SitemapPage> works with their PDF files, as far as everybody can read them
     */
    public function works(Context $context, int $part): Generator
    {
        if (! $this->hasContent($context)) {
            return;
        }

        $works = $this->worksOf($context)->with($this->files->relations())
            ->orderBy('publications.publication_id')
            ->forPage($part, self::WORKS_IN_PART)
            ->get();

        foreach ($works as $work) {
            $work->submission->setRelation('context', $context);
            yield from $this->inAllLanguages($context, $work->url(...), $work->last_modified);

            foreach ($this->urls->forAnyLanguage(fn () => $this->files->of($work)) as $file) {
                if ($file->isOpen && $file->file->file?->mimetype === self::PDF) {
                    yield new SitemapPage($file->address, $work->last_modified);
                }
            }
        }
    }

    /** @return Builder<Publication> */
    private function worksOf(Context $context): Builder
    {
        return $this->works->online()->whereRelation('submission', 'context_id', $context->id);
    }

    private function hasContent(Context $context): bool
    {
        return $context->publishing_mode !== PublishingMode::None;
    }

    /** @return array<string, CarbonInterface|null> the last change, if it is known, by the path below the address of the context */
    private function paths(Context $context): array
    {
        $paths = array_fill_keys(array_keys(array_filter([
            '' => true,
            'about/submissions' => true,
            'about/contact' => true,
            'about/editorialMasthead' => true,
            'about/aboutThisPublishingSystem' => true,
            'about' => ! $context->about->isEmpty(),
            'about/editorialHistory' => $context->enable_enrollment_masthead,
            'about/privacy' => ! PrivacyStatement::of($context)->isEmpty(),
            'information/readers' => ! $context->reader_information->isEmpty(),
            'information/authors' => ! $context->author_information->isEmpty(),
            'information/librarians' => ! $context->librarian_information->isEmpty(),
            'information/competingInterestGuidelines' => ! $context->competing_interests->isEmpty(),
            'announcement' => $context->enable_announcements,
            'search' => $this->hasContent($context),
        ])), null);

        $custom = NavigationMenuItem::query()->ofOwner($context)
            ->where('type', NavigationMenuItemType::Custom->value)
            ->whereNotNull('path')->where('path', '!=', '')
            ->orderBy('navigation_menu_item_id')
            ->pluck('path');

        foreach ($custom as $path) {
            $paths[trim($path, '/')] = null;
        }

        if ($context->enable_announcements) {
            foreach ($this->announcements->forReaders($context)->get() as $announcement) {
                $paths["announcement/view/$announcement->id"] = $announcement->date_posted;
            }
        }

        if ($this->hasContent($context)) {
            $paths = [...$paths, ...$this->source->paths($context)];
        }

        return $paths;
    }

    /**
     * @param  callable(): string  $url
     * @return Generator<SitemapPage>
     */
    private function inAllLanguages(Context $context, callable $url, ?CarbonInterface $changed): Generator
    {
        foreach ($context->locales() as $locale) {
            yield new SitemapPage($this->urls->inLanguage($locale, $url(...)), $changed);
        }
    }
}
