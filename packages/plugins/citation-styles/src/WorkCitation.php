<?php

namespace CitationStyles;

use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Plugins\PluginSettings;

/** How to cite a work or a part of it, in the styles and files that its context has chosen. */
final readonly class WorkCitation
{
    public function __construct(private Cited $cited, private PluginSettings $settings) {}

    /** The one that readers see first. */
    public function primaryStyle(): string
    {
        return $this->settings->get('primary_citation_style');
    }

    /** The one that readers see first can be missing among those they choose from. */
    public function has(string $style): bool
    {
        return $style === $this->primaryStyle() || isset($this->styles()[$style]);
    }

    /**
     * Those that readers choose from. Beside another one the first is always there, so that there is a way back to it.
     *
     * @param  string|null  $active  the one that is shown, if it is not the first
     * @return array<string, string> addresses of the page with the citation, by style
     */
    public function styles(?string $active = null): array
    {
        $back = in_array($active, [null, $this->primaryStyle()], true) ? [] : [$this->primaryStyle()];

        return collect(Styles::LABELS)->only([...$this->settings->get('enabled_citation_styles'), ...$back])
            ->map(fn (string $label, string $style) => Styles::address($this->cited, $style))->all();
    }

    /** @return array<string, string> addresses by format */
    public function downloads(): array
    {
        return collect($this->settings->get('enabled_citation_downloads'))
            ->mapWithKeys(fn (string $format) => [$format => Styles::download($this->cited, $format)])->all();
    }

    public function html(?string $style = null): string
    {
        return Citation::html($this->data(), $style ?? $this->primaryStyle());
    }

    public function data(): CitationData
    {
        $publication = $this->cited->work->publication;

        // What is published keeps the place that was noted then, as it keeps the name of the context.
        $place = $publication->isPublished() && ContextIdentity::isNotedIn($publication)
            ? $publication->publisher_location
            : ($this->cited->kind->placeOf($this->cited->work->submission->context) ?: $this->settings->get('publisher_location'));

        return new CitationData($this->cited, $place);
    }
}
