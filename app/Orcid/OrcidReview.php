<?php

namespace App\Orcid;

use App\Dois\DoiAddress;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Support\Html;

/**
 * A review as an activity on the ORCID record of the reviewer, in the JSON of
 * version 3.0. Everybody can read it there: only an open review of an article
 * that is online says what was reviewed. Load RELATIONS before.
 */
final readonly class OrcidReview
{
    public const array RELATIONS = ['submission.journal', 'submission.currentPublication.doi', 'reviewer'];

    public function __construct(private ReviewAssignment $review) {}

    /** @return list<string> translation keys of settings that ORCID wants to know and the journal has not filled in */
    public static function missingSettings(Journal $journal): array
    {
        return array_keys(array_filter([
            'manager.setup.onlineIssn' => blank($journal->online_issn),
            'orcid.manager.settings.city' => blank($journal->orcid_city),
            'common.country' => blank($journal->country),
        ]));
    }

    /** @return array<string, mixed> */
    public function entry(): array
    {
        $journal = $this->review->submission->journal;

        return [
            'reviewer-role' => 'reviewer',
            'review-type' => 'review',
            'review-completion-date' => [
                'year' => ['value' => $this->review->date_completed->format('Y')],
                'month' => ['value' => $this->review->date_completed->format('m')],
                'day' => ['value' => $this->review->date_completed->format('d')],
            ],
            // The journal as it is today. The review was not published under an older name.
            'review-group-id' => "issn:$journal->online_issn",
            'convening-organization' => [
                'name' => $journal->publisher_institution ?: (string) $journal->name->best(),
                'address' => ['city' => $journal->orcid_city, 'country' => $journal->country],
            ],
            'review-identifiers' => ['external-id' => [[
                'external-id-type' => 'source-work-id',
                'external-id-value' => (string) $this->review->review_round_id,
                'external-id-relationship' => 'part-of',
            ]]],
            ...$this->subject(),
        ];
    }

    /** @return array<string, mixed> */
    private function subject(): array
    {
        $submission = $this->review->submission;
        $publication = $submission->currentPublication;

        if ($this->review->review_method->hidesReviewer() || ! $publication?->isPublished()) {
            return [];
        }

        $address = new DoiAddress($submission->journal)->ofArticle($publication);
        $titles = array_map(fn (string $title) => trim(Html::text($title)), $publication->title->all());

        return array_filter([
            'subject-url' => ['value' => $address],
            'review-url' => ['value' => $address],
            'subject-type' => 'journal-article',
            'subject-name' => array_filter([
                'title' => ['value' => trim(Html::text((string) ($publication->title->in($submission->locale) ?? $publication->title->best())))],
                'translated-title' => OrcidWork::translation($titles, $submission->locale),
            ]),
            'subject-external-identifier' => $publication->doi === null ? null : OrcidWork::doi($publication->doi, 'self'),
        ]);
    }
}
