<?php

namespace CitationStyles;

use Pkp\Core\Events\ListingCitationStyles;
use Pkp\Core\Events\NotingContextIdentity;
use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Queries\WorkPage;

/** Each application says what kind of work it has. */
abstract class CitationStylesPlugin extends Plugin
{
    public static function settings(): array
    {
        $name = 'plugins.generic.citationStyleLanguage.settings';

        return [
            Field::string('primary_citation_style')->options(Styles::LABELS)->default(Styles::DEFAULT)
                ->label("$name.citationFormatsPrimary")->description("$name.citationFormatsPrimaryDescription"),
            Field::list('enabled_citation_styles')->options(Styles::LABELS)->default(array_keys(Styles::LABELS))
                ->label("$name.citationFormats")->description("$name.citationFormatsDescription"),
            Field::list('enabled_citation_downloads')->options(ReferenceFile::LABELS)->default(array_keys(ReferenceFile::LABELS))
                ->label("$name.citationDownloads")->description("$name.citationDownloadsDescription"),
            Field::string('publisher_location')
                ->label("$name.publisherLocation")->description("$name.publisherLocation.description"),
        ];
    }

    public function boot(): void
    {
        $this->fill('work.actions', 'citation-styles::button', fn (WorkPage $work) => $this->button(Cited::work($work, $this->app->make(KindOfWork::class))));
        $this->listen(NotingContextIdentity::class, fn (NotingContextIdentity $event) => $event->published->fill([
            'publisher_location' => $this->app->make(KindOfWork::class)->placeOf($event->context) ?: $this->setting('publisher_location', $event->context),
        ]));
        $this->listen(ListingCitationStyles::class, function (ListingCitationStyles $event) {
            $event->styles = array_map(
                // Its name in the repository now.
                fn (string $style) => $style === 'vancouver' ? 'nlm-citation-sequence' : $style,
                $this->setting('enabled_citation_styles', $event->context),
            );
        });
    }

    /** @return array<string, mixed> for the view */
    protected function button(Cited $cited): array
    {
        return [
            'url' => Styles::address($cited, $this->setting('primary_citation_style')),
            // For themes that show the citation on the page itself.
            'citation' => new WorkCitation($cited, $this->app->make(PluginManager::class)->settings($this->name(), $cited->work->submission->context)),
        ];
    }
}
