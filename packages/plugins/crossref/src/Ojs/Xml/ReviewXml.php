<?php

namespace Crossref\Ojs\Xml;

use App\Identifiers\KindsOfJournals;
use Crossref\Xml\ContributorsXml;
use Crossref\Xml\Elements;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\CitableReviews;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\Markup;
use Pkp\Core\Xml\XmlBuilder;

/** The records of public reviews. */
final readonly class ReviewXml
{
    public const array RELATIONS = ['context', 'publications.doi', 'reviewAssignments.doi', 'reviewAssignments.reviewRound', 'reviewAssignments.reviewer'];

    private Elements $elements;

    public function __construct(private Submission $submission, private XmlBuilder $xml)
    {
        $this->elements = new Elements($xml);
    }

    /** @param Collection<int, Doi> $only the DOIs of these reviews */
    public function write(Collection $only): void
    {
        self::reviews($this->submission, $only)->each($this->review(...));
    }

    /**
     * Those that have what Crossref needs: a review without the DOI of the article makes no sense there.
     *
     * @param  Collection<int, Doi>  $dois
     * @return Collection<int, ReviewAssignment>
     */
    public static function reviews(Submission $submission, Collection $dois): Collection
    {
        return $submission->reviewAssignments->toBase()
            ->filter(fn (ReviewAssignment $review) => $dois->contains('doi_id', $review->doi_id)
                && CitableReviews::includes($review)
                && self::reviewed($submission, $review)?->doi !== null)
            ->values();
    }

    /** The version that has the DOI of what was reviewed. If all versions share one DOI, that is the current one. */
    private static function reviewed(Submission $submission, ReviewAssignment $review): ?Publication
    {
        return $submission->publications->find($submission->context->doi_versioning
            ? $review->reviewRound?->publication_id
            : $submission->current_publication_id);
    }

    private function review(ReviewAssignment $review): void
    {
        $locale = $this->submission->locale;
        $version = $this->submission->publications->find($review->reviewRound->publication_id) ?? self::reviewed($this->submission, $review);

        $this->xml->group('peer_review', [
            // Crossref counts the first round as 0.
            'revision-round' => max(0, $review->round - 1), 'type' => 'referee-report',
        ], function () use ($review, $version, $locale) {
            new ContributorsXml($this->xml, $locale)->ofReview($review);
            $this->xml->group('titles', [], fn () => $this->xml->leaf('title', __('plugins.importexport.crossref.reviewTitle', [
                'publicationTitle' => Html::text($version->fullTitle($locale)),
                'revisionNumber' => $review->reviewRound->round,
                'reviewNumber' => $this->number($review),
            ], $locale)));
            $this->elements->date('review_date', $review->date_completed);

            // Free text could tell who an anonymous reviewer is.
            if ($review->review_method === ReviewMethod::Open) {
                Markup::of((string) $review->competing_interests)->writeInline($this->xml, 'competing_interest_statement');
            }

            $this->xml->leaf('running_number', $review->id);
            $this->xml->group('rel:program', [], fn () => $this->xml->group('rel:related_item', [], fn () => $this->xml
                ->leaf('rel:inter_work_relation', self::reviewed($this->submission, $review)->doi->doi, ['relationship-type' => 'isReviewOf', 'identifier-type' => 'doi'])));
            $this->elements->doi($review->doi, KindsOfJournals::addressOfReviews($version, $review));
        });
    }

    /** Its place among the public reviews of the round, by the day on which they were finished. */
    private function number(ReviewAssignment $review): int
    {
        return 1 + $this->submission->reviewAssignments->toBase()
            ->filter(fn (ReviewAssignment $other) => $other->review_round_id === $review->review_round_id && CitableReviews::includes($other))
            ->sortBy(fn (ReviewAssignment $other) => [$other->date_completed, $other->id])
            ->values()->search(fn (ReviewAssignment $other) => $other->id === $review->id);
    }
}
