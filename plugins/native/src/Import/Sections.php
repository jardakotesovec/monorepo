<?php

namespace NativeXml\Import;

use App\ImportExport\Xml\Element;
use App\Models\Section;
use App\Support\Localized;
use Illuminate\Support\Collection;
use NativeXml\Format;

/** Finds the sections of the journal by what the file calls them. A file with issues can bring new ones. */
final class Sections
{
    /** @var Collection<int, Section>|null */
    private ?Collection $sections = null;

    /** @var array<string, Section> by the name that the articles of the present issue use */
    private array $names = [];

    /** The sections of the last issue say nothing about the next. */
    public function startNext(): void
    {
        $this->names = [];
    }

    public function find(string $name, Session $session): ?Section
    {
        return $this->names[$name] ?? $this->withText('abbreviation', [$name], $session) ?? $this->withText('title', [$name], $session);
    }

    /** One that comes with an issue. It is created if the journal has none like it. */
    public function take(Element $element, string $issueTitle, Session $session): void
    {
        $locale = $session->journal->primary_locale;
        $abbreviations = $element->localized('abbrev', $locale);
        $titles = $element->localized('title', $locale);

        $section = $this->withText('abbreviation', $abbreviations, $session)
            ?? $this->withText('title', $titles, $session)
            ?? ($abbreviations === [] || $titles === [] ? null : $this->create($element, $abbreviations, $titles, $session));

        if ($section === null) {
            $session->error('plugins.importexport.native.import.error.sectionTitleOrAbbrevMissing', [
                'sectionName' => array_first($titles) ?? array_first($abbreviations) ?? $element->attribute('ref'),
                'issueTitle' => $issueTitle,
            ]);

            return;
        }

        foreach (array_filter([$element->attribute('ref'), ...$abbreviations], filled(...)) as $name) {
            $this->names[$name] ??= $section;
        }
    }

    /**
     * @param  array<string>  $texts
     */
    private function withText(string $attribute, array $texts, Session $session): ?Section
    {
        $locale = $session->journal->primary_locale;
        $has = fn (Localized $present, bool $anyLanguage) => array_intersect($anyLanguage ? $present->all() : [$present->in($locale)], $texts) !== [];
        $this->sections ??= $session->journal->sections()->orderBy('seq')->orderBy('section_id')->get();

        return $this->sections->first(fn (Section $section) => $has($section->$attribute, false))
            ?? $this->sections->first(fn (Section $section) => $has($section->$attribute, true));
    }

    /**
     * @param  array<string, string>  $abbreviations
     * @param  array<string, string>  $titles
     */
    private function create(Element $element, array $abbreviations, array $titles, Session $session): Section
    {
        // Review forms are not in the file, and the number that it gives is that of another form here.
        $section = $session->journal->sections()->create([
            ...array_map(fn (string $flag) => Session::isTrue($element->attribute($flag)), array_combine(Format::SECTION_FLAGS, Format::SECTION_FLAGS)),
            'abbreviation' => $abbreviations,
            'title' => $titles,
            'policy' => $element->localized('policy', $session->journal->primary_locale),
            'seq' => (int) $element->attribute('seq'),
            'abstract_word_count' => $session->number($element->attribute('abstract_word_count'), 0x7FFFFFFF),
        ]);
        $this->sections->push($section);
        $session->run->report->item(__('section.sections'), (string) $section->title, $section->id);

        return $section;
    }
}
