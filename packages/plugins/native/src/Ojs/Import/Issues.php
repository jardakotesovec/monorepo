<?php

namespace NativeXml\Ojs\Import;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Collection;
use NativeXml\Import\Session;
use Pkp\Core\ImportExport\Xml\Element;

/** Finds the issues of the journal by volume, number, year and title, as the format has nothing else. */
final readonly class Issues
{
    /** @param Element|null $identification `issue_identification` */
    public static function identifies(?Element $identification): bool
    {
        return $identification !== null && array_any($identification->children, fn (Element $part) => $part->value() !== null);
    }

    /**
     * @return array{volume: int|null, number: string|null, year: int|null, title: array<string, string>, show_volume: bool, show_number: bool, show_year: bool, show_title: bool}
     */
    public function read(Element $identification, Session $session): array
    {
        $volume = $session->number($identification->text('volume'));
        $number = $session->valid($identification->text('number'), ['max:40']);
        $year = $session->number($identification->text('year'));
        $title = $identification->localized('title', $session->context->primary_locale);

        return [
            'volume' => $volume, 'number' => $number, 'year' => $year, 'title' => $title,
            'show_volume' => $volume !== null, 'show_number' => $number !== null, 'show_year' => $year !== null, 'show_title' => $title !== [],
        ];
    }

    /**
     * Those that it can be.
     *
     * @param  array<string, mixed>  $identification  from read()
     * @return Collection<int, Issue>
     */
    public function find(array $identification, Session $session): Collection
    {
        $given = array_filter(array_intersect_key($identification, array_flip(['volume', 'number', 'year'])), fn ($value) => $value !== null);
        $issues = $session->context->issues()->where($given)->orderBy('issue_id')->get()
            ->filter(fn (Issue $issue) => $identification['title'] === [] || array_intersect($issue->title->all(), $identification['title']) !== []);

        // "Vol. 1 (2020)" is not Vol. 1 No. 3 (2020), unless there is nothing better.
        $exact = $issues->filter(fn (Issue $issue) => array_all(
            ['volume', 'number', 'year'],
            fn (string $part) => isset($given[$part]) || blank($issue->$part) || ! $issue->{"show_$part"},
        ));

        return $exact->isEmpty() ? $issues : $exact;
    }

    /**
     * The issue of an article that is not written inside of one. If the journal
     * has none, the editors get a new one that is not published.
     */
    public function forArticle(Element $element, Session $session): Issue
    {
        $identification = $this->read($element, $session);
        $issues = $this->find($identification, $session);
        $issue = $issues->first() ?? $session->context->issues()->create([...$identification, 'published' => false]);

        if ($issues->count() > 1) {
            $session->error('plugins.importexport.native.import.error.severalIssues', ['issue' => $issue->identification()]);
        } elseif ($issues->isEmpty()) {
            $session->warnIfDone('plugins.importexport.native.import.warning.issueCreated', ['issue' => $issue->identification()]);
        }

        return $issue;
    }
}
