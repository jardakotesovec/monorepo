<?php

namespace Eidos;

use Pkp\Core\Website\ActiveTheme;

/** The colours of the page, from the two that managers choose or from one for each part. */
final readonly class Palette
{
    public const string PRIMARY = '#F4F1EA';

    public const string BACKGROUND = '#FDFBF7';

    public const string DARK = '#2B2B2A';

    /** Transparency of lines: 20 %. */
    private const string LINE = '33';

    /** Colours up to this brightness need light text. */
    private const int DARK_UNTIL = 130;

    public function __construct(private ActiveTheme $theme) {}

    /** @return array<string, string> */
    public function variables(): array
    {
        return $this->theme->option('color_mode') === 'advanced' ? $this->fromParts() : $this->fromPrimaryAndAccent();
    }

    /** @return array<string, string> */
    private function fromPrimaryAndAccent(): array
    {
        $primary = $this->color('primary_color', self::PRIMARY);
        $accent = $this->color('accent_color', self::DARK);

        return [
            '--color-primary' => $primary,
            '--color-secondary' => $accent,
            '--color-line' => self::DARK.self::LINE,
            // Header and footer must not look brighter than the page.
            ...self::brightness($primary) > self::brightness(self::BACKGROUND) ? ['--color-background' => '#ffffff'] : [],
            ...self::isDark($primary) ? [
                '--color-text-on-primary' => '#ffffff',
                '--color-line-on-primary' => '#ffffff'.self::LINE,
            ] : [
                '--color-text-on-primary' => 'rgba(0, 0, 0, 0.85)',
                '--color-line-on-primary' => 'rgba(0, 0, 0, 0.2)',
            ],
            ...self::isDark($accent) ? [
                '--color-page-links' => 'var(--color-secondary)',
                '--color-button-background' => 'var(--color-background)',
                '--color-button-text' => 'var(--color-secondary)',
                '--color-overlay-text' => 'var(--color-secondary)',
                '--color-overlay-line' => $accent.self::LINE,
            ] : [
                // Too light for text on the page.
                '--color-page-links' => 'var(--color-text)',
                '--color-button-background' => 'var(--color-secondary)',
                '--color-button-text' => 'var(--color-page-text)',
                '--color-overlay-text' => 'var(--color-text)',
                '--color-overlay-line' => 'var(--color-line)',
            ],
            '--color-header-background' => 'var(--color-primary)',
            '--color-header-text' => 'var(--color-text-on-primary)',
            '--color-header-line' => 'var(--color-line-on-primary)',
            '--color-page-background' => 'var(--color-background)',
            '--color-page-text' => 'var(--color-text)',
            '--color-page-line' => 'var(--color-line)',
            '--color-block-background' => 'var(--color-primary)',
            '--color-block-text' => 'var(--color-text-on-primary)',
            '--color-overlay-background' => 'var(--color-background)',
            '--color-footer-background' => 'var(--color-primary)',
            '--color-footer-text' => 'var(--color-text-on-primary)',
        ];
    }

    /** @return array<string, string> */
    private function fromParts(): array
    {
        $header = $this->color('header_text_color', self::DARK);
        $page = $this->color('page_text_color', self::DARK);
        $blockBackground = $this->color('block_background_color', self::PRIMARY);
        $block = $this->color('block_text_color', self::DARK);

        return [
            '--color-header-background' => $this->color('header_background_color', self::PRIMARY),
            '--color-header-text' => $header,
            '--color-header-line' => $header.self::LINE,
            '--color-page-background' => $this->color('page_background_color', self::BACKGROUND),
            '--color-page-text' => $page,
            '--color-page-links' => $this->color('page_link_color', self::DARK),
            '--color-page-line' => $page.self::LINE,
            '--color-button-background' => $this->color('button_background_color', self::BACKGROUND),
            '--color-button-text' => $this->color('button_text_color', self::DARK),
            '--color-block-background' => $blockBackground,
            '--color-block-text' => $block,
            '--color-overlay-background' => $blockBackground,
            '--color-overlay-text' => $block,
            '--color-overlay-line' => $block.self::LINE,
            '--color-footer-background' => $this->color('footer_background_color', self::PRIMARY),
            '--color-footer-text' => $this->color('footer_text_color', self::DARK),
        ];
    }

    /** Older settings can have anything in them. */
    private function color(string $option, string $otherwise): string
    {
        $color = (string) $this->theme->option($option);

        return preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : $otherwise;
    }

    private static function isDark(string $color): bool
    {
        return self::brightness($color) <= self::DARK_UNTIL;
    }

    /** As people see it, from 0 for black to 255 for white. */
    private static function brightness(string $color): float
    {
        [$red, $green, $blue] = array_map(hexdec(...), str_split(substr($color, 1), 2));

        return sqrt(.241 * $red ** 2 + .691 * $green ** 2 + .068 * $blue ** 2);
    }
}
