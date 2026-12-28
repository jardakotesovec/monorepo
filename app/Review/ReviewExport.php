<?php

namespace App\Review;

use App\Files\PdfDocument;
use App\Jats\Front;
use App\Jats\JatsArticle;
use App\Models\ReviewAssignment;
use App\Models\ReviewComment;
use App\Models\ReviewFormElement;
use App\Oai\ArticleMetadata;
use App\Support\Html;
use App\Xml\XmlBuilder;
use Illuminate\Support\Arr;

/** A review as a file. Load RELATIONS before. */
final readonly class ReviewExport
{
    public const array RELATIONS = ['submission.journal', 'submission.currentPublication', 'submission.reviewAssignments', 'reviewer', 'recommendation', 'comments', 'formResponses', 'reviewForm.elements'];

    /** @param bool $forAuthor without the name of the reviewer and what is meant for the editors only */
    public function __construct(private ReviewAssignment $review, private bool $forAuthor) {}

    /** To read and print. */
    public function html(): string
    {
        return view('reviews.export', [...$this->data(), 'journalName' => (string) $this->review->submission->journal->name])->render();
    }

    public function pdf(): string
    {
        return PdfDocument::fromHtml($this->html(), $this->data()['title']);
    }

    /** A reviewer report in JATS 1.2. */
    public function xml(): string
    {
        $data = $this->data();
        $metadata = new ArticleMetadata($this->review->submission->currentPublication);
        $xml = new XmlBuilder;

        return url()->forAnyLanguage(fn () => $xml->doctype('article', JatsArticle::PUBLIC_ID, JatsArticle::SYSTEM_ID)
            ->group('article', [
                'xmlns:xlink' => 'http://www.w3.org/1999/xlink', 'xmlns:ali' => 'http://www.niso.org/schemas/ali/1.0/', 'article-type' => 'reviewer-report', 'dtd-version' => '1.2',
            ], fn () => $xml->group('front', [], function () use ($xml, $metadata, $data) {
                new Front($xml, $metadata)->writeJournal();
                $xml->group('article-meta', [], fn () => $this->writeReport($xml, $data));
            }))->toString());
    }

    /** @param array<string, mixed> $data */
    private function writeReport(XmlBuilder $xml, array $data): void
    {
        $xml->leaf('article-id', $data['submissionId'], ['pub-id-type' => 'publisher-id'])
            ->group('title-group', [], fn () => $xml->group('article-title', [], fn () => $xml->text($data['title'])))
            ->group('contrib-group', [], fn () => $xml->group('contrib', ['contrib-type' => 'author'], function () use ($xml, $data) {
                if ($data['isAnonymous']) {
                    $xml->group('anonymous');
                }

                $xml->leaf('role', __('user.role.reviewer').': '.$data['reviewer'], ['specific-use' => 'reviewer']);
            }))
            ->group('pub-history', [], fn () => $xml->group('event', ['event-type' => 'current-submission-review-completed'], fn () => $xml
                ->leaf('event-desc', 'Current Submission Review Completed')
                ->group('date', ['iso-8601-date' => $data['dateCompleted']->toDateString()], fn () => Front::day($xml, $data['dateCompleted']))));

        if (filled($data['licenseUrl'])) {
            $xml->group('permissions', [], fn () => $xml->group('license', ['xlink:href' => $data['licenseUrl']], fn () => $xml->leaf('ali:license_ref', $data['licenseUrl'])));
        }

        $xml->group('custom-meta-group', [], function () use ($xml, $data) {
            $meta = fn (string $name, string $value) => $value === '' ? null : $xml->group('custom-meta', [], fn () => $xml->leaf('meta-name', $name)->leaf('meta-value', $value));

            foreach ($data['answers'] as $answer) {
                $meta($answer['question'], implode(', ', $answer['answers']));
            }

            foreach (['submission-comments' => $data['commentsForAuthor'], 'submission-comments-private' => $data['commentsForEditor']] as $name => $comments) {
                foreach ($comments as $index => $text) {
                    $meta($name.(count($comments) > 1 ? '-'.($index + 1) : ''), $text);
                }
            }

            $meta('peer-review-stage', 'pre-publication');
            $meta('peer-review-recommendation', $data['recommendation']);
        });
    }

    /** Only what the reviewer wrote, for a table. */
    public function text(): string
    {
        return implode("\n\n", [
            ...array_map(fn (array $answer) => implode("\n", [$answer['question'], ...$answer['answers']]), $this->answers()),
            ...$this->comments(true),
            ...($this->forAuthor ? [] : $this->comments(false)),
        ]);
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        $publication = $this->review->submission->currentPublication;

        return [
            'submissionId' => $this->review->submission_id,
            'title' => Html::text($publication?->fullTitle()),
            'licenseUrl' => $publication?->license_url,
            'reviewer' => $this->forAuthor ? $this->letter() : $this->review->reviewer->name(),
            'isAnonymous' => $this->forAuthor,
            'dateCompleted' => $this->review->date_completed,
            'recommendation' => (string) $this->review->recommendation?->title,
            'answers' => $this->answers(),
            'commentsForAuthor' => $this->comments(true),
            'commentsForEditor' => $this->forAuthor ? [] : $this->comments(false),
        ];
    }

    /** The first reviewer of the submission is A. */
    private function letter(): string
    {
        $position = $this->review->submission->reviewAssignments->sortBy('review_id')->pluck('reviewer_id')->unique()->values()->search($this->review->reviewer_id);
        $letter = 'A';

        for ($i = 0; $i < $position; $i++) {
            $letter = str_increment($letter);
        }

        return $letter;
    }

    /** @return list<array{question: string, answers: list<string>}> */
    private function answers(): array
    {
        $given = $this->review->formResponses->pluck('response_value', 'review_form_element_id');

        return ($this->review->reviewForm->elements ?? collect())
            ->filter(fn (ReviewFormElement $question) => $question->included || ! $this->forAuthor)
            ->map(fn (ReviewFormElement $question) => [
                'question' => Html::text((string) $question->question),
                'answers' => $question->element_type->hasOptions()
                    ? $question->chosen($given->get($question->id))
                    : array_values(array_map(strval(...), array_filter(Arr::wrap($given->get($question->id)), filled(...)))),
            ])
            ->values()->all();
    }

    /** @return list<string> */
    private function comments(bool $forAuthor): array
    {
        return $this->review->comments
            ->where('viewable', $forAuthor)
            ->sortBy('comment_id')
            ->map(fn (ReviewComment $comment) => Html::text($comment->comments))
            ->filter()
            ->values()->all();
    }
}
