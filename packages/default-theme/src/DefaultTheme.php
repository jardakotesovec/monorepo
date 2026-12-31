<?php

namespace DefaultTheme;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\ActiveTheme;
use Pkp\Core\Website\PageContents;
use Pkp\Core\Website\Theme;

/** The default theme of version 3, with the same pages, classes and options. Each application has its own part. */
abstract class DefaultTheme extends Theme
{
    protected const string LABEL = 'plugins.themes.default.option.';

    /** Whether the search page lists everything before somebody searches. */
    protected const bool SEARCH_LISTS_ALL = true;

    /** The one of all pages, if there is no other for their headings. The first is that of new contexts. */
    private const array FONTS = [
        'notoSans' => ['"Noto Sans", '.self::SYSTEM_FONTS],
        'notoSerif' => ['"Noto Serif", '.self::SYSTEM_FONTS],
        'notoSerif_notoSans' => ['"Noto Sans", '.self::SYSTEM_FONTS, '"Noto Serif", serif'],
        'notoSans_notoSerif' => ['"Noto Serif", serif', '"Noto Sans", serif'],
        'lato' => ['Lato, sans-serif'],
        'lora' => ['Lora, serif'],
        'lora_openSans' => ['"Open Sans", sans-serif', 'Lora, serif'],
    ];

    private const string SYSTEM_FONTS = '-apple-system, BlinkMacSystemFont, "Segoe UI", "Roboto", "Oxygen-Sans", "Ubuntu", "Cantarell", "Helvetica Neue", sans-serif';

    private const string BASE_COLOUR = '#1E6292';

    /** The directory with the views that only this application has, or that it has in another way. */
    abstract protected function ownViews(): string;

    /** The option that shows the description of the context on its home page, with the names that it had in version 3. */
    abstract protected function descriptionOption(): Field;

    /** @return list<Field> */
    protected function ownOptions(Context $context): array
    {
        return [];
    }

    public function views(): array
    {
        return [$this->manifest->path("resources/{$this->ownViews()}"), ...parent::views()];
    }

    public function options(Context|Site $owner): array
    {
        return [
            Field::string('typography')->label(self::LABEL.'typography.label')->description(self::LABEL.'typography.description.'.config('pkp.app'))
                ->default('notoSans')
                ->options(array_combine(array_keys(self::FONTS), array_map(fn (string $font) => self::LABEL."typography.$font", array_keys(self::FONTS)))),
            Field::string('base_colour')->color()->label(self::LABEL.'colour.label')->description(self::LABEL.'colour.description')->default(self::BASE_COLOUR),
            // The pages of the site show nothing of these.
            ...($owner instanceof Site ? [] : [
                $this->descriptionOption()->heading('manager.setup.contextSummary')->default(false),
                ...$this->ownOptions($owner),
                Field::boolean('use_homepage_image_as_header')->heading(self::LABEL.'useHomepageImageAsHeader.label')
                    ->label(self::LABEL.'useHomepageImageAsHeader.option')->description(self::LABEL.'useHomepageImageAsHeader.description')->default(false),
                Field::string('display_stats')->label(self::LABEL.'displayStats.label')->default('none')->options([
                    'none' => self::LABEL.'displayStats.none',
                    'bar' => self::LABEL.'displayStats.bar',
                    'line' => self::LABEL.'displayStats.line',
                ]),
            ]),
        ];
    }

    public function menuAreas(): array
    {
        return ['primary' => 'common.navigation.site', 'user' => 'common.navigation.user'];
    }

    /** Without the blocks of the home page and of a work: nobody chooses them here, so the pages say themselves what they show. */
    public function contents(ActiveTheme $theme): PageContents
    {
        $options = $theme->options();
        $isSite = ! isset($options['display_stats']);

        return new PageContents(
            // Of plugins.
            sidebarMetadata: ['crossrefplugin::metadata-blocks.crossmark'],
            showsUsage: ! $isSite && $options['display_stats'] !== 'none',
            fullTextsInLists: true,
            latestIsContinuous: true,
            commentsByVersion: true,
            searchListsAll: static::SEARCH_LISTS_ALL,
        );
    }

    public function cssVariables(ActiveTheme $theme): array
    {
        $fonts = self::FONTS[$theme->option('typography')] ?? self::FONTS['notoSans'];
        $colour = $theme->option('base_colour');
        $colour = preg_match('/^#[0-9a-f]{6}$/Di', $colour) === 1 ? $colour : self::BASE_COLOUR;
        $isDark = self::brightness($colour) <= 130;

        return [
            '--font' => $fonts[0],
            '--font-heading' => $fonts[1] ?? $fonts[0],
            '--base-colour' => $colour,
            '--base-colour-text' => $isDark ? '#fff' : 'rgba(0, 0, 0, 0.84)',
            '--base-colour-border' => $isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.2)',
        ];
    }

    /** From 0, black, to 256. */
    private static function brightness(string $colour): float
    {
        [$red, $green, $blue] = array_map(hexdec(...), str_split(substr($colour, 1), 2));

        return sqrt($red ** 2 * .241 + $green ** 2 * .691 + $blue ** 2 * .068);
    }
}
