<?php

namespace App\Jats;

use Carbon\CarbonInterface;
use Illuminate\Support\Arr;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\PublicReviews;
use Pkp\Core\Review\PublicReviewRound;
use Pkp\Core\Xml\XmlBuilder;

/** The reviews that everybody can read and the answers of the authors, as parts of the JATS of the article. */
final readonly class ReviewReports
{
    public function __construct(private PublicReviews $reviews) {}

    public function write(XmlBuilder $xml, WorkMetadata $metadata): void
    {
        $reports = $answers = 0;

        foreach ($this->reviews->ofSubmission($metadata->work->submission)->rounds as $round) {
            foreach ($round->reviews as $review) {
                $this->report($xml, $metadata, $round, $review->loadMissing('reviewForm.elements'), ++$reports);
            }

            if ($round->response !== null && ! HtmlContent::isEmpty($round->response->text->best($metadata->locale))) {
                $this->answer($xml, $metadata, $round, ++$answers);
            }
        }
    }

    private function report(XmlBuilder $xml, WorkMetadata $metadata, PublicReviewRound $round, ReviewAssignment $review, int $number): void
    {
        $locale = $metadata->locale;
        $content = new HtmlContent($xml);
        $xml->group('sub-article', ['article-type' => 'reviewer-report', 'id' => "rr$number"], function () use ($xml, $metadata, $round, $review, $number, $locale, $content) {
            $xml->group('front-stub', [], function () use ($xml, $metadata, $round, $review, $number, $locale, $content) {
                $xml->leaf('article-id', $review->doi?->doi, ['pub-id-type' => 'doi']);
                $this->title($xml, 'publication.jats.reviewerReport', $metadata, $round, $number);
                $xml->group('contrib-group', [], fn () => $xml->group('contrib', ['contrib-type' => 'author'], function () use ($xml, $review, $locale) {
                    if ($review->review_method->hidesReviewer()) {
                        $xml->group('anonymous');
                    } else {
                        People::person($xml, $review->reviewer, '', $locale);
                        $xml->leaf('aff', $review->reviewer->affiliation->best($locale));
                    }

                    $xml->leaf('role', 'Reviewer', ['specific-use' => 'reviewer']);
                }));

                if ($review->competing_interests_declared) {
                    $xml->group('author-notes', [], fn () => $content->group('fn',
                        HtmlContent::isEmpty($review->competing_interests) ? e(__('reviewer.submission.competingInterests.declaredNone', locale: $locale)) : $review->competing_interests,
                        ['fn-type' => 'coi-statement'], hasOnlyParagraphs: true));
                }

                $this->date($xml, $review->date_completed);
                $this->related($xml, $round->version->doi?->doi, 'peer-reviewed-article', "ro-rr$number");
                $this->facts($xml, [
                    'PeerReviewType' => match ($review->review_method) {
                        ReviewMethod::Open => 'all-identities-visible',
                        ReviewMethod::Anonymous => 'single-anonymized',
                        ReviewMethod::DoubleAnonymous => 'double-anonymized',
                    },
                    'peer-review-revision-round' => $round->number,
                    'peer-review-recommendation' => match ($review->recommendation?->type) {
                        RecommendationType::Approved => 'accept',
                        RecommendationType::NotApproved => 'reject',
                        RecommendationType::RevisionsRequested => 'revision',
                        default => null,
                    },
                ]);
            });
            self::text($xml, $review);
        });
    }

    /** What the reviewer says to the authors: the answers to the form, or the comments. */
    public static function text(XmlBuilder $xml, ReviewAssignment $review): void
    {
        $content = new HtmlContent($xml);
        $given = $review->formResponses->pluck('response_value', 'review_form_element_id');
        $answers = ($review->reviewForm->elements ?? collect())
            ->filter(fn (ReviewFormElement $question) => $question->included)
            ->map(fn (ReviewFormElement $question) => [
                WorkMetadata::plain((string) $question->question),
                $question->element_type->hasOptions()
                    ? array_map(e(...), $question->chosen($given->get($question->id)))
                    : array_map(strval(...), array_values(array_filter(Arr::wrap($given->get($question->id)), filled(...)))),
            ])
            ->filter(fn (array $answer) => $answer[1] !== []);
        $comments = $review->comments->where('viewable', true)->sortBy('comment_id')
            ->reject(fn (ReviewComment $comment) => HtmlContent::isEmpty($comment->comments));

        if ($answers->isEmpty() && $comments->isEmpty()) {
            return;
        }

        $xml->group('body', [], function () use ($xml, $content, $answers, $comments) {
            // Paragraphs come before sections.
            foreach ($comments as $comment) {
                $content->paragraphs($comment->comments);
            }

            foreach ($answers as [$question, $texts]) {
                $xml->group('sec', [], function () use ($xml, $content, $question, $texts) {
                    $xml->leaf('title', $question);

                    foreach ($texts as $text) {
                        $content->paragraphs(nl2br($text));
                    }
                });
            }
        });
    }

    private function answer(XmlBuilder $xml, WorkMetadata $metadata, PublicReviewRound $round, int $number): void
    {
        $response = $round->response;
        $locale = $metadata->locale;

        $xml->group('sub-article', ['article-type' => 'author-comment', 'id' => "ar$number"], function () use ($xml, $metadata, $round, $response, $locale, $number) {
            $xml->group('front-stub', [], function () use ($xml, $metadata, $round, $response, $locale, $number) {
                $this->title($xml, 'publication.jats.authorResponse', $metadata, $round);
                $xml->group('contrib-group', [], function () use ($xml, $response, $locale) {
                    foreach ($response->contributors->all() ?: [null] as $author) {
                        $xml->group('contrib', ['contrib-type' => 'author'], function () use ($xml, $author, $locale) {
                            $author instanceof Contributor ? People::person($xml, $author, $author->name($locale), $locale) : $xml->group('anonymous');
                            $xml->leaf('role', 'Author', ['specific-use' => 'author']);
                        });
                    }
                });
                $this->date($xml, $response->created_at);

                foreach ($round->reviews->values() as $index => $review) {
                    $this->related($xml, $review->doi?->doi, 'reviewer-report', "ro-ar$number-".($index + 1));
                }

                $this->facts($xml, ['peer-review-revision-round' => $round->number]);
            });
            new HtmlContent($xml)->group('body', $response->text->best($locale));
        });
    }

    private function title(XmlBuilder $xml, string $key, WorkMetadata $metadata, PublicReviewRound $round, ?int $number = null): void
    {
        $title = __($key, [
            'articleTitle' => $metadata->titles()[$metadata->locale] ?? array_first($metadata->titles()) ?? '',
            'reviewNumber' => $number, 'roundNumber' => $round->number, 'versionString' => $round->version->versionName(),
        ], $metadata->locale);
        $xml->group('title-group', [], fn () => $xml->leaf('article-title', $title));
    }

    private function date(XmlBuilder $xml, ?CarbonInterface $date): void
    {
        if ($date !== null) {
            $xml->group('pub-date', ['date-type' => 'pub', 'publication-format' => 'electronic', 'iso-8601-date' => $date->toDateString()], fn () => Front::day($xml, $date));
        }
    }

    private function related(XmlBuilder $xml, ?string $doi, string $type, string $id): void
    {
        if (filled($doi)) {
            $xml->group('related-object', ['id' => $id, 'document-id' => $doi, 'document-id-type' => 'doi', 'document-type' => $type]);
        }
    }

    /** @param array<string, string|int|null> $facts */
    private function facts(XmlBuilder $xml, array $facts): void
    {
        $xml->group('custom-meta-group', [], function () use ($xml, $facts) {
            foreach (array_filter($facts, filled(...)) as $name => $value) {
                $xml->group('custom-meta', [], fn () => $xml->leaf('meta-name', $name)->leaf('meta-value', $value));
            }
        });
    }
}
