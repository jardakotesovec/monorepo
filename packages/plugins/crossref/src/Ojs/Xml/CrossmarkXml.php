<?php

namespace Crossref\Ojs\Xml;

use App\Identifiers\KindsOfJournals;
use Closure;
use Crossref\Ojs\ReaderServices;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\UpdateType;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\CitableReviews;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/**
 * What readers see in the Crossmark window: updates of the article, its
 * history, funding and reviews. Its labels are in English for everybody.
 */
final readonly class CrossmarkXml
{
    private const array RECOMMENDATIONS = [
        RecommendationType::Approved->value => 'Approved',
        RecommendationType::NotApproved->value => 'Not Approved',
        RecommendationType::RevisionsRequested->value => 'Revisions Requested',
        RecommendationType::WithComments->value => 'With Comments',
    ];

    private ReaderServices $services;

    public function __construct(private Submission $submission, private XmlBuilder $xml)
    {
        $this->services = ReaderServices::of($submission->context);
    }

    /** With a DOI for each version it says which one updates which. Crossref does not take it without the address of the policy. */
    public function isUsed(): bool
    {
        return $this->services->updatePolicyDoi !== null && ($this->services->hasCrossmark || $this->submission->context->doi_versioning);
    }

    /**
     * @param  list<Publication>  $earlier  versions with DOIs of their own, the oldest first
     * @param  Closure(): mixed  $programs  funders and licence, which belong in here if there is a Crossmark
     */
    public function write(Publication $article, array $earlier, Closure $programs): void
    {
        $this->xml->group('crossmark', [], function () use ($article, $earlier, $programs) {
            $this->xml->leaf('crossmark_policy', $this->services->updatePolicyDoi);
            $updated = array_map(fn (Publication $version) => $version->doi->doi, $earlier);

            if ($this->replacesOneWithSameDoi($article)) {
                array_unshift($updated, $article->doi->doi);
            }

            if ($updated !== []) {
                $this->xml->group('updates', [], fn () => array_map(fn (string $doi) => $this->xml->leaf('update', $doi, [
                    'type' => ($article->update_type ?? UpdateType::NewVersion)->value,
                    'date' => $article->date_published?->toDateString(),
                ]), $updated));
            }

            $this->xml->group('custom_metadata', [], function () use ($article, $programs) {
                $this->assertion('published', 'Published', 'publication_history', 'Publication History', $article->date_published?->toDateString());
                $this->assertion('funding_statement', 'Funding Statement', 'funding_information', 'Funding Information',
                    Html::text($article->funding_statement->in($this->submission->locale)));
                $this->reviews($article);
                $programs();
            });
        });
    }

    /** Readers of the DOI got another version before. */
    private function replacesOneWithSameDoi(Publication $article): bool
    {
        return $this->services->hasCrossmark && $this->submission->publications->contains(
            fn (Publication $version) => $version->isPublished() && $version->doi_id === $article->doi_id && $version->id !== $article->id,
        );
    }

    /**
     * The last review by each reviewer until this version. Those of earlier
     * versions count, because the final version is often not reviewed itself.
     */
    private function reviews(Publication $article): void
    {
        if (! new DoiSettings($this->submission->context)->has(IdentifiedKind::REVIEW)) {
            return;
        }

        $positions = $this->submission->publications
            ->sortBy(fn (Publication $version) => [...$version->versionRank(), $version->id])
            ->values()->mapWithKeys(fn (Publication $version, int $position) => [$version->id => $position]);
        $versions = $this->submission->publications->keyBy('publication_id');
        $order = fn (ReviewAssignment $review) => [$positions[$review->reviewRound->publication_id], $review->date_completed];

        /** @var Collection<int, ReviewAssignment> $reviews */
        $reviews = $this->submission->reviewAssignments->toBase()
            // Only those whose links work.
            ->filter(fn (ReviewAssignment $review) => $review->doi !== null && CitableReviews::includes($review)
                && $versions->get($review->reviewRound?->publication_id)?->isPublished()
                && $positions[$review->reviewRound->publication_id] <= $positions[$article->id])
            ->sort(fn (ReviewAssignment $a, ReviewAssignment $b) => $order($a) <=> $order($b))
            ->keyBy('reviewer_id')
            ->sort(fn (ReviewAssignment $a, ReviewAssignment $b) => $order($b) <=> $order($a));

        if ($reviews->isEmpty()) {
            return;
        }

        $current = $this->submission->context->doi_versioning ? $article : $versions->get($this->submission->current_publication_id) ?? $article;
        $record = KindsOfJournals::addressOfReviews($current);
        $number = 0;
        $assert = function (string $name, string $label, string $value, string $address) use (&$number) {
            $this->assertion($name, $label, 'article-reports', 'Latest Review of Each Reviewer', $value, ['order' => $number++, 'href' => $address]);
        };

        $assert('peer-review-record', 'Peer Review Record', $record, $record);
        $reviews->each(fn (ReviewAssignment $review) => $assert(
            "review-report-$review->id", 'Review Report', $this->describe($review, $versions[$review->reviewRound->publication_id]), $review->doi->url(),
        ));
    }

    /** E.g. "PMUR 1.0, Approved, Jane Doe, 2026-05-02, https://doi.org/10.1234/abc". */
    private function describe(ReviewAssignment $review, Publication $version): string
    {
        return implode(', ', array_filter([
            $version->version_stage === null ? null : "{$version->version_stage->value} $version->version_major.$version->version_minor",
            $review->recommendation === null ? null : self::RECOMMENDATIONS[$review->recommendation->type->value],
            $review->review_method === ReviewMethod::Open ? $review->reviewer?->name($this->submission->locale) : null,
            $review->date_completed->toDateString(),
            $review->doi->url(),
        ]));
    }

    /** @param array<string, string|int> $attributes */
    private function assertion(string $name, string $label, string $group, string $groupLabel, ?string $text, array $attributes = []): void
    {
        $this->xml->leaf('assertion', $text, ['name' => $name, 'label' => $label, 'group_name' => $group, 'group_label' => $groupLabel, ...$attributes]);
    }
}
