<?php

namespace Pkp\Core\Decisions\Rules;

use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Mail\Decisions\NewReviewRound as NewReviewRoundMail;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;

final class NewReviewRound extends DecisionRules
{
    public function stages(): array
    {
        return [$this->review];
    }

    /** The one that ends keeps its state. */
    public function roundToConclude(Submission $submission, ?ReviewRound $present): ?ReviewRound
    {
        return null;
    }

    public function opensRound(): bool
    {
        return true;
    }

    public function mailToAuthors(Submission $submission): string
    {
        return NewReviewRoundMail::class;
    }

    public function filesFrom(): array
    {
        return [$this->review->revisions()->value => true];
    }

    public function filesTo(): FileStage
    {
        return $this->review->filesForReview();
    }

    protected function key(): string
    {
        return 'editor.submission.decision.newReviewRound';
    }

    public function completedDescription(string $title): string
    {
        return __("{$this->key()}.completedDescription", ['title' => $title]);
    }

    public function filesHint(): string
    {
        return __('editor.submission.decision.promoteFiles.review');
    }
}
