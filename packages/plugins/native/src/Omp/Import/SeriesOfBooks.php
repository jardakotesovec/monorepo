<?php

namespace NativeXml\Omp\Import;

use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Rules\Issn;

/** Finds the series of the press by their paths. */
final readonly class SeriesOfBooks
{
    /** The series of a version, if it has one. It is created if the press does not have it. */
    public function of(Element $version, Session $session): ?Series
    {
        $element = $version->child('series') ?? new Element('series', [], $version->line);
        // Files of 3.3 only have its path.
        $path = $element->text('path') ?? $version->attribute('series');

        if ($path === null) {
            return null;
        }

        $series = $session->context->sections()->where('path', $path)->first();

        // What the form for series would refuse cannot be an address.
        return $series ?? ($session->valid($path, ['max:255', 'regex:/^[a-zA-Z0-9._-]+$/D']) === null ? null : $this->create($element, $path, $session));
    }

    private function create(Element $element, string $path, Session $session): Series
    {
        $locale = $session->context->primary_locale;
        $online = $session->valid($element->text('onlineIssn'), [new Issn]);
        $print = $session->valid($element->text('printIssn'), [new Issn]);

        $series = $session->context->sections()->create([
            'path' => $path,
            'title' => $element->localized('title', $locale) ?: [$locale => $path],
            'subtitle' => $element->localized('subtitle', $locale),
            'description' => $element->localized('description', $locale),
            'online_issn' => $online,
            'print_issn' => $print === $online ? null : $print,
            'seq' => Session::seq($element->text('sequence'), 0),
        ]);
        $session->pluginFields->take($element, $series, $session);
        $session->warnIfDone('plugins.importexport.native.import.warning.seriesAdded', ['title' => (string) $series->title, 'path' => $path]);
        $session->run->report->item(__('section.section'), (string) $series->title, $series->id);

        return $series;
    }
}
