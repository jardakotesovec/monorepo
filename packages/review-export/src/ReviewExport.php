<?php

namespace Pkp\ReviewExport;

use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Review\ReviewText;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/** A review as a file. Load RELATIONS before. */
final readonly class ReviewExport
{
    public const array RELATIONS = ['submission.context', 'submission.currentPublication', 'submission.reviewAssignments', 'reviewer', 'recommendation', 'comments', 'formResponses', 'reviewForm.elements'];

    private const string PUBLIC_ID = '-//NLM//DTD JATS (Z39.96) Journal Publishing DTD v1.2 20190208//EN';

    private const string SYSTEM_ID = 'https://jats.nlm.nih.gov/publishing/1.2/JATS-journalpublishing1.dtd';

    private ReviewText $text;

    /** @param bool $forAuthor without the name of the reviewer and what is meant for the editors only */
    public function __construct(private ReviewAssignment $review, private bool $forAuthor)
    {
        $this->text = new ReviewText($review, $forAuthor);
    }

    /** To read and print. */
    public function html(): string
    {
        return view('review-export::review', [...$this->data(), 'contextName' => (string) $this->review->submission->context->name])->render();
    }

    public function pdf(): string
    {
        return PdfDocument::fromHtml($this->html(), $this->data()['title']);
    }

    /** A reviewer report in JATS 1.2. */
    public function xml(): string
    {
        $data = $this->data();
        $metadata = new WorkMetadata($this->review->submission->currentPublication);
        $xml = new XmlBuilder;

        return url()->forAnyLanguage(fn () => $xml->doctype('article', self::PUBLIC_ID, self::SYSTEM_ID)
            ->group('article', [
                'xmlns:xlink' => 'http://www.w3.org/1999/xlink', 'xmlns:ali' => 'http://www.niso.org/schemas/ali/1.0/', 'article-type' => 'reviewer-report', 'dtd-version' => '1.2',
            ], fn () => $xml->group('front', [], function () use ($xml, $metadata, $data) {
                new JournalMeta($xml, $metadata)->write();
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
                ->group('date', ['iso-8601-date' => $data['dateCompleted']->toDateString()], fn () => $xml
                    ->leaf('day', $data['dateCompleted']->format('d'))->leaf('month', $data['dateCompleted']->format('m'))->leaf('year', $data['dateCompleted']->year))));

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
            'answers' => $this->text->answers(),
            'commentsForAuthor' => $this->text->comments(true),
            'commentsForEditor' => $this->forAuthor ? [] : $this->text->comments(false),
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
}
