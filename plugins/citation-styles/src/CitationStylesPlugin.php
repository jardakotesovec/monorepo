<?php

namespace CitationStyles;

use App\Events\ListingCitationStyles;
use App\Events\NotingJournalIdentity;
use App\Fields\Field;
use App\Plugins\Plugin;
use App\Queries\ArticlePage;

final class CitationStylesPlugin extends Plugin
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
        $this->fill('article.actions', 'citation-styles::button', fn (ArticlePage $article) => [
            'url' => Styles::address($article, $this->setting('primary_citation_style')),
        ]);
        $this->listen(NotingJournalIdentity::class, fn (NotingJournalIdentity $event) => $event->published->fill([
            'publisher_location' => $this->setting('publisher_location', $event->journal),
        ]));
        $this->listen(ListingCitationStyles::class, function (ListingCitationStyles $event) {
            $event->styles = array_map(
                // Its name in the repository now.
                fn (string $style) => $style === 'vancouver' ? 'nlm-citation-sequence' : $style,
                $this->setting('enabled_citation_styles', $event->journal),
            );
        });
    }
}
