<?php

namespace Eidos;

use App\Extensions\Contracts\HomepageBlock;
use App\Fields\Field;
use App\Models\Journal;
use App\Models\Site;
use App\Website\ActiveTheme;
use App\Website\Blocks\Blocks;
use App\Website\Theme;
use Eidos\Blocks\HowToSubmitBlock;

/** The theme that is there with every installation, and below all others. */
final class EidosTheme extends Theme
{
    public function boot(): void
    {
        $this->extend(HomepageBlock::class, HowToSubmitBlock::class);
    }

    public static function options(Journal|Site $owner): array
    {
        $isJournal = $owner instanceof Journal;
        $blocks = app(Blocks::class);
        $text = fn (string $name) => Field::string($name)->localized();
        $label = 'plugins.themes.eidos.option.';

        return [
            Field::string('header')->label("{$label}header.label")->description("{$label}header.description")->default('default')->options([
                'default' => "{$label}header.default",
                'boxed' => "{$label}header.default-boxed",
                'line' => "{$label}header.line",
            ]),
            ...(! $isJournal ? [] : [
                Field::string('homepage_image_position')->label("{$label}homepageImagePosition.label")->description("{$label}homepageImagePosition.description")->default('above')->options([
                    'above' => "{$label}homepageImagePosition.above",
                    'behind' => "{$label}homepageImagePosition.behind",
                    'below' => "{$label}homepageImagePosition.below",
                    'none' => "{$label}homepageImagePosition.none",
                ]),
            ]),
            $text('tagline')->label("{$label}tagline.label")->description("{$label}tagline.description"),
            Field::string('site_width')->label("{$label}siteWidth.label")->description("{$label}siteWidth.description")->default('full')->options([
                'full' => "{$label}siteWidth.full",
                'fixed' => "{$label}siteWidth.fixed",
            ]),
            ...(! $isJournal ? [] : [
                Field::string('issue_toc')->label("{$label}issueToc.label")->description("{$label}issueToc.description")->default('none')->options([
                    'galleys' => "{$label}issueToc.galleys",
                    'covers' => "{$label}issueToc.covers",
                    'none' => "{$label}issueToc.default",
                ]),
                Field::string('issue_archives')->label("{$label}issueArchives.label")->description("{$label}issueArchives.description")->default('default')->options([
                    'default' => "{$label}issueArchives.default",
                    'covers' => "{$label}issueArchives.covers",
                    'list' => "{$label}issueArchives.list",
                ]),
            ]),

            // The home page
            Field::list('homepage_blocks')->label("{$label}homepageBlocks.label")->description("{$label}homepageBlocks.description")
                ->options($blocks->homepageChoices($owner))->open()->ordered()
                ->default($isJournal
                    ? ['homepage-blocks.highlights', 'homepage-blocks.announcement', 'homepage-blocks.about', 'homepage-blocks.how-to-submit',
                        // Until there is an issue, or for good in a journal without issues, the articles stand for themselves.
                        $owner->current_issue_id === null ? 'homepage-blocks.latest-articles' : 'homepage-blocks.issue-toc']
                    : ['homepage-blocks.highlights', 'homepage-blocks.contexts', 'homepage-blocks.announcement', 'homepage-blocks.about']),
            ...(! $isJournal ? [] : [
                $text('how_to_submit_title')->label("{$label}howToSubmitTitle.label")->description("{$label}howToSubmitTitle.description")->default('navigation.submissions'),
                $text('how_to_submit_text')->multiline()->label("{$label}howToSubmitText.label")->description("{$label}howToSubmitText.description")->default("{$label}howToSubmitText.default"),
                $text('how_to_submit_action')->label("{$label}howToSubmitAction.label")->description("{$label}howToSubmitAction.description")->default("{$label}howToSubmitAction.default"),
            ]),
            $text('latest_articles_title')->label("{$label}homepageBlocks.latestArticlesTitle.label")->description("{$label}homepageBlocks.latestArticlesTitle.desc")
                ->default('submissions.published.latest'),
            $text('latest_articles_description')->multiline()->label("{$label}homepageBlocks.latestArticlesDescription.label")->description("{$label}homepageBlocks.latestArticlesDescription.desc")
                ->default($isJournal ? 'submissions.published.latest.description' : 'submissions.published.latest.description.site'),
            $text('search_block_title')->label("{$label}homepageBlocks.searchBlockTitle.label")->description("{$label}homepageBlocks.searchBlockTitle.desc")
                ->default('submissions.search.findArticle'),
            $text('search_block_description')->multiline()->label("{$label}homepageBlocks.searchBlockDescription.label")->description("{$label}homepageBlocks.searchBlockDescription.desc")
                ->default('submissions.search.searchArchiveCount'),
            ...(! $isJournal ? [] : [
                $text('browse_by_category_title')->label("{$label}homepageBlocks.browseByCategoryTitle.label")->description("{$label}homepageBlocks.browseByCategoryTitle.desc")
                    ->default('submissions.browseByCategory'),
                $text('browse_by_category_description')->multiline()->label("{$label}homepageBlocks.browseByCategoryDescription.label")->description("{$label}homepageBlocks.browseByCategoryDescription.desc")
                    ->default('submissions.browseByCategory.description'),

                // The page of an article
                Field::list('highlight_article_metadata')->label("{$label}highlightArticleMetadata.label")->description("{$label}highlightArticleMetadata.description")
                    ->options($blocks->articleChoices())->open()->ordered()
                    ->default(['metadata-blocks.doi']),
                Field::list('sidebar_article_metadata')->label("{$label}sidebarArticleMetadata.label")->description("{$label}sidebarArticleMetadata.description")
                    ->options($blocks->articleChoices())->open()->ordered()
                    ->default(['metadata-blocks.version', 'metadata-blocks.date-published', 'metadata-blocks.date-submitted', 'metadata-blocks.peer-review']),
                Field::list('share_options')->label("{$label}shareOptions.label")->description("{$label}shareOptions.description")->ordered()->options([
                    'email' => 'email.email',
                    'linkedin' => 'plugins.themes.eidos.share.linkedin',
                    'whatsapp' => 'plugins.themes.eidos.share.whatsapp',
                    'facebook' => 'plugins.themes.eidos.share.facebook',
                    'reddit' => 'plugins.themes.eidos.share.reddit',
                    'x' => 'plugins.themes.eidos.share.twitterX',
                    'telegram' => 'plugins.themes.eidos.share.telegram',
                    'copy' => 'submission.howToCite.copyToClipboard',
                ])->default(['email', 'linkedin', 'whatsapp', 'facebook', 'reddit', 'x', 'telegram', 'copy']),
                Field::string('usage_statistics')->label("{$label}usageStatistics.label")->description("{$label}usageStatistics.description")->default('show')->options([
                    'show' => "{$label}usageStatistics.show",
                    'none' => "{$label}usageStatistics.none",
                ]),
            ]),

            ...self::colors(),
        ];
    }

    public function menuAreas(): array
    {
        return [
            'primary' => 'plugins.themes.eidos.nav.primary',
            'user' => 'plugins.themes.eidos.nav.user',
            'homepage' => 'plugins.themes.eidos.nav.homepage',
            'policy' => 'plugins.themes.eidos.nav.policy',
        ];
    }

    public function cssVariables(ActiveTheme $theme): array
    {
        return new Palette($theme)->variables();
    }

    /** @return list<Field> */
    private static function colors(): array
    {
        $label = 'plugins.themes.eidos.option.';
        $color = fn (string $name, string $key, string $default, string $mode) => Field::string($name)->color()
            ->label("$label$key.label")->default($default)->onlyIf('color_mode', $mode);

        return [
            Field::string('color_mode')->label("{$label}colorMode.label")->description("{$label}colorMode.description")->default('default')->options([
                'default' => "{$label}colorMode.default",
                'advanced' => "{$label}colorMode.advanced",
            ]),
            $color('primary_color', 'primaryColor', Palette::PRIMARY, 'default')->description("{$label}primaryColor.description"),
            $color('accent_color', 'accentColor', Palette::DARK, 'default')->description("{$label}accentColor.description"),
            $color('page_background_color', 'pageBackgroundColor', Palette::BACKGROUND, 'advanced'),
            $color('page_text_color', 'pageTextColor', Palette::DARK, 'advanced'),
            $color('page_link_color', 'pageLinkColor', Palette::DARK, 'advanced'),
            $color('header_background_color', 'headerBackgroundColor', Palette::PRIMARY, 'advanced'),
            $color('header_text_color', 'headerTextColor', Palette::DARK, 'advanced'),
            $color('button_background_color', 'buttonBackgroundColor', Palette::BACKGROUND, 'advanced'),
            $color('button_text_color', 'buttonTextColor', Palette::DARK, 'advanced'),
            $color('block_background_color', 'blockBackgroundColor', Palette::PRIMARY, 'advanced'),
            $color('block_text_color', 'blockTextColor', Palette::DARK, 'advanced'),
            $color('footer_background_color', 'footerBackgroundColor', Palette::PRIMARY, 'advanced'),
            $color('footer_text_color', 'footerTextColor', Palette::DARK, 'advanced'),
        ];
    }
}
