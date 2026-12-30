<?php

namespace App\Oai\Formats;

use App\Publications\ArticleFacts;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkMetadata;

/** An article in the fields of MARC 21, in the language of the article. */
final readonly class MarcRecord
{
    /** What it reads. */
    public const array RELATIONS = ['section', 'issue'];

    private WorkMetadata $metadata;

    public function __construct(private Publication $article)
    {
        $this->metadata = new WorkMetadata($article);
    }

    /** Field 008: dates, place and language at fixed positions, 40 characters in all. */
    public function fixedData(): ?string
    {
        $date = $this->article->date_published;

        return $date === null ? null : $date->format('ymd').'s'.$date->format('Y').'    xx '.str_repeat(' ', 17).$this->language().'  ';
    }

    /** @return list<MarcField> without empty ones */
    public function fields(): array
    {
        $fields = [];

        foreach ($this->all() as [$tag, $indicators, $subfields]) {
            $subfields = array_values(array_filter($subfields, fn (array $subfield) => filled($subfield[1])));

            if ($subfields !== []) {
                $fields[] = new MarcField($tag, $indicators, $subfields);
            }
        }

        return $fields;
    }

    /** @return iterable<array{string, string, list<array{string, string|null}>}> tag, the two indicators, subfields */
    private function all(): iterable
    {
        $article = $this->article;
        $doi = $article->submission->context->enable_dois ? $article->doi?->doi : null;

        foreach ($this->metadata->issns() as $issn) {
            yield ['022', '  ', [['a', $issn]]];
        }

        if ($doi) {
            yield ['024', '7 ', [['a', $doi], ['2', 'doi']]];
        }

        yield ['042', '  ', [['a', 'dc']]];
        yield from $this->contributors();
        yield ['245', '00', $this->title()];
        yield ['251', '  ', [['a', $article->version_stage ? $article->versionName() : null]]];
        yield ['260', '  ', [['b', $this->inLanguage($this->metadata->publishers())], ['c', $article->issue?->date_published?->toDateString()]]];
        yield ['500', '  ', [['a', WorkMetadata::plain($article->summary_of_changes->in($this->metadata->locale))]]];
        yield ['500', '  ', [['a', WorkMetadata::plain($article->coverage->in($this->metadata->locale))]]];
        yield ['520', '  ', [['a', $this->inLanguage($this->metadata->abstracts())]]];
        yield ['540', '  ', [['a', $this->metadata->copyright()], ['u', $article->license_url]]];
        yield ['546', '  ', [['a', $this->language()]]];

        foreach (['disciplines', 'subjects'] as $vocabulary) {
            foreach ($this->metadata->terms($vocabulary)[$this->metadata->locale] ?? [] as $term) {
                yield ['653', '  ', [['a', $term]]];
            }
        }

        yield ['655', ' 4', [['a', $this->inLanguage(ArticleFacts::types($this->metadata))]]];
        yield ['773', '0 ', [['t', $this->metadata->contextName()], ['g', implode(', ', array_filter([$article->issue?->identification($this->metadata->locale), $article->pages ?: $article->article_number]))]]];

        // The version that this one replaces.
        if ($predecessor = $this->metadata->predecessor()) {
            yield ['780', '02', [['i', $predecessor->versionName()], ['o', $this->metadata->hasOwnDoi($predecessor) ? $predecessor->doi->doi : $this->metadata->addressOf($predecessor)]]];
        }

        foreach ($this->metadata->formats() as $format) {
            yield ['856', '  ', [['q', $format]]];
        }

        yield ['856', '40', [['u', $this->metadata->address()]]];
    }

    /** @return iterable<array{string, string, list<array{string, string|null}>}> */
    private function contributors(): iterable
    {
        $tag = $this->article->contributors->count() === 1 ? '100' : '720';

        foreach ($this->article->contributors as $contributor) {
            yield [$tag, '1 ', [
                ['a', $this->name($contributor)],
                ...$contributor->affiliations->map(fn (Affiliation $affiliation) => ['u', $affiliation->ror ?: WorkMetadata::plain($affiliation->displayName($this->metadata->locale))])->all(),
                ['0', $contributor->url],
                ['0', $contributor->is_orcid_verified ? $contributor->orcid : null],
            ]];
        }
    }

    /** @return list<array{string, string|null}> */
    private function title(): array
    {
        $locale = $this->article->title->bestLocale($this->metadata->locale);

        return $locale === null ? [] : [
            ['a', WorkMetadata::plain(e($this->article->prefix->in($locale) ?? '').' '.$this->article->title->in($locale))],
            ['b', WorkMetadata::plain($this->article->subtitle->in($locale))],
        ];
    }

    private function name(Contributor $contributor): string
    {
        return $this->inLanguage($this->metadata->names($contributor));
    }

    /** @param array<string, string> $texts */
    private function inLanguage(array $texts): string
    {
        return $texts[$this->metadata->locale] ?? array_first($texts) ?? '';
    }

    private function language(): string
    {
        return Languages::toBibliographic($this->metadata->locale) ?? 'und';
    }
}
