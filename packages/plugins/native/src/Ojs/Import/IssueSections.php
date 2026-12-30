<?php

namespace NativeXml\Ojs\Import;

use NativeXml\Import\Session;
use NativeXml\Ojs\ArticleFormat;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Section;

/** Takes the sections that come with an issue out of the file. */
final readonly class IssueSections
{
    /** It is created if the journal has none like it. The articles of the issue can name it in any way that the file does. */
    public function take(Element $element, string $issueTitle, Session $session): void
    {
        $locale = $session->context->primary_locale;
        $abbreviations = $element->localized('abbrev', $locale);
        $titles = $element->localized('title', $locale);

        $section = $session->sections->with('abbreviation', $abbreviations, $session)
            ?? $session->sections->with('title', $titles, $session)
            ?? ($abbreviations === [] || $titles === [] ? null : $this->create($element, $abbreviations, $titles, $session));

        if ($section === null) {
            $session->error('plugins.importexport.native.import.error.sectionTitleOrAbbrevMissing', [
                'sectionName' => array_first($titles) ?? array_first($abbreviations) ?? $element->attribute('ref'),
                'issueTitle' => $issueTitle,
            ]);

            return;
        }

        foreach (array_filter([$element->attribute('ref'), ...$abbreviations], filled(...)) as $name) {
            $session->sections->name($name, $section);
        }
    }

    /**
     * @param  array<string, string>  $abbreviations
     * @param  array<string, string>  $titles
     */
    private function create(Element $element, array $abbreviations, array $titles, Session $session): Section
    {
        // Review forms are not in the file, and the number that it gives is that of another form here.
        $section = $session->context->sections()->create([
            ...array_map(fn (string $flag) => Session::isTrue($element->attribute($flag)), array_combine(ArticleFormat::SECTION_FLAGS, ArticleFormat::SECTION_FLAGS)),
            'abbreviation' => $abbreviations,
            'title' => $titles,
            'policy' => $element->localized('policy', $session->context->primary_locale),
            'seq' => (int) $element->attribute('seq'),
            'abstract_word_count' => $session->number($element->attribute('abstract_word_count'), 0x7FFFFFFF),
        ]);
        $session->sections->add($section);
        $session->run->report->item(__('section.sections'), (string) $section->title, $section->id);

        return $section;
    }
}
