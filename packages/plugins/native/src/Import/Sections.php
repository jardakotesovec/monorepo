<?php

namespace NativeXml\Import;

use Illuminate\Support\Collection;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Localized;

/** Finds the sections of the context by what the file calls them. */
final class Sections
{
    /** @var Collection<int, Section>|null */
    private ?Collection $sections = null;

    /** @var array<string, Section> by the name that the present part of the file uses */
    private array $names = [];

    /** The section of a version. A draft can be without one. */
    public function of(Element $version, Submission $submission, Session $session): ?Section
    {
        $name = $version->attribute('section_ref');
        $title = (string) array_first($version->localized('title', $submission->locale));

        if ($name === null) {
            $submission->isDraft() || $session->error('plugins.importexport.native.error.missingSection', ['title' => $title]);

            return null;
        }

        $section = $this->names[$name] ?? $this->with('abbreviation', [$name], $session) ?? $this->with('title', [$name], $session);

        if ($section === null) {
            $session->error('plugins.importexport.native.import.error.sectionNotFound', ['sectionAbbrev' => $name, 'title' => $title]);
        }

        return $section;
    }

    /**
     * One that has one of these texts, better in the primary language than in another.
     *
     * @param  'abbreviation'|'title'  $attribute
     * @param  array<string>  $texts
     */
    public function with(string $attribute, array $texts, Session $session): ?Section
    {
        $locale = $session->context->primary_locale;
        $has = fn (Localized $present, bool $anyLanguage) => array_intersect($anyLanguage ? $present->all() : [$present->in($locale)], $texts) !== [];
        $this->sections ??= $session->context->sections()->orderBy('seq')->orderBy('section_id')->get();

        return $this->sections->first(fn (Section $section) => $has($section->getAttribute($attribute), false))
            ?? $this->sections->first(fn (Section $section) => $has($section->getAttribute($attribute), true));
    }

    /** From here on the file means this one by the name. The first one stays. */
    public function name(string $name, Section $section): void
    {
        $this->names[$name] ??= $section;
    }

    public function forgetNames(): void
    {
        $this->names = [];
    }

    /** One that was created just now. */
    public function add(Section $section): void
    {
        $this->sections?->push($section);
    }
}
