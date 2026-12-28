<?php

namespace App\Identifiers;

use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\SubmissionFile;

/**
 * Makes an identifier from a pattern of the journal, e.g. "%j.v%vi%i.%a".
 *
 * %j initials of the journal, %v volume, %i number and %Y year of the issue,
 * %a number of the submission, %g of the galley, %f of the file, %p pages, and
 * %x the publisher id.
 */
final readonly class Pattern
{
    /** Without signs that identifiers do not allow. */
    private const string INITIALS = '-._;()\/A-Za-z0-9';

    /** @throws MissingPart */
    public static function fill(string $pattern, Publication|Galley|SubmissionFile|Issue|ReviewAssignment $item, Journal $journal): string
    {
        $publication = match (true) {
            $item instanceof Publication => $item,
            $item instanceof Galley => $item->loadMissing('publication.issue')->publication,
            $item instanceof SubmissionFile => $item->owner instanceof Galley ? $item->owner->loadMissing('publication.issue')->publication : ($item->owner instanceof Publication ? $item->owner : null),
            default => null,
        };
        $issue = $item instanceof Issue ? $item : $publication?->loadMissing('issue')->issue;
        $initials = strtolower((string) $journal->acronym->in($journal->primary_locale));

        $values = [
            '%j' => preg_replace('/[^'.self::INITIALS.']/', '', $initials),
            '%x' => $item instanceof ReviewAssignment ? null : $item->publisher_id,
            '%v' => $issue?->volume,
            '%i' => $issue?->number,
            '%Y' => $issue?->year,
            '%a' => $publication?->submission_id,
            '%p' => $publication?->pages,
            '%g' => $item instanceof Galley ? $item->id : null,
            '%f' => $item instanceof SubmissionFile ? $item->id : null,
        ];

        return (string) preg_replace_callback('/%[a-zA-Z]/', fn (array $symbol) => filled($values[$symbol[0]] ?? null)
            ? (string) $values[$symbol[0]]
            : throw new MissingPart($symbol[0], $publication !== null && $issue === null && in_array($symbol[0], ['%v', '%i', '%Y'], true)), $pattern);
    }
}
