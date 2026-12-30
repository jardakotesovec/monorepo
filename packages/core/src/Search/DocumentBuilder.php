<?php

namespace Pkp\Core\Search;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Events\SearchComposing;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;

/** Collects what can be searched of a work: its texts, its people, its keywords and its files. */
final readonly class DocumentBuilder
{
    /** Columns of these texts hold 64 KB in MySQL. */
    private const int MAX_SHORT_TEXT = 60_000;

    public function __construct(private TextExtraction $extraction, private WorkFiles $files) {}

    /** @return SearchDocument|null null if the work is not published */
    public function build(Submission $submission): ?SearchDocument
    {
        $publication = $submission->currentPublication?->setRelation('submission', $submission);

        if (! $publication?->isPublished()) {
            return null;
        }

        $publication->loadMissing(['contributors.affiliations', ...$this->files->relations()]);
        $bodies = [];

        foreach ($this->files->of($publication) as $file) {
            $bodies[$file->language ?? $submission->locale][] = $this->textOf($file);
        }

        // Beside the text and not in it, so that a search in the titles or abstracts alone does not find them.
        foreach ([$publication->keywords, $publication->subjects] as $terms) {
            foreach ($terms->all() as $locale => $names) {
                $bodies[$locale][] = TextExtraction::clean(implode(', ', $names));
            }
        }

        event($composing = new SearchComposing($publication));

        foreach ($composing->texts() as $locale => $texts) {
            $bodies[$locale][] = TextExtraction::clean(implode(' ', array_map($this->plain(...), $texts)));
        }

        $authors = $this->people($publication->contributors->all());
        $locales = array_unique([$submission->locale, ...array_keys($publication->title->all()), ...array_keys($publication->abstract->all()), ...array_keys($bodies)]);
        $texts = [];

        foreach ($locales as $locale) {
            $texts[$locale] = [
                'title' => $this->plain($publication->fullTitle($locale)),
                'abstract' => $this->plain((string) $publication->abstract->in($locale)),
                'body' => TextExtraction::clean(implode(' ', $bodies[$locale] ?? [])),
                'authors' => $authors,
            ];
        }

        return new SearchDocument($submission->id, $publication->id, $submission->context_id, $texts);
    }

    private function textOf(WorkFile $work): string
    {
        $file = $work->file->file;

        return $file !== null && Storage::disk('local')->exists($file->path)
            ? $this->extraction->of(Storage::disk('local')->path($file->path), $file->mimetype)
            : '';
    }

    /** @param list<Contributor> $contributors with their names in all languages, as people may know any of them */
    private function people(array $contributors): string
    {
        $names = [];

        foreach ($contributors as $contributor) {
            array_push($names, ...[
                ...array_values($contributor->given_name->all()),
                ...array_values($contributor->family_name->all()),
                ...array_values($contributor->preferred_public_name->all()),
                $contributor->name(),
                ...$contributor->affiliations->map(fn (Affiliation $affiliation) => $affiliation->displayName())->all(),
            ]);
        }

        return $this->plain(implode(' ', array_unique(array_filter($names))));
    }

    private function plain(string $html): string
    {
        return mb_strcut(TextExtraction::clean(html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 0, self::MAX_SHORT_TEXT, 'UTF-8');
    }
}
