<?php

namespace App\Decisions\Rules;

use App\Decisions\DecisionRules;
use App\Enums\FileStage;
use App\Enums\WorkflowStage;
use App\Mail\Decisions\NewReviewRound as NewReviewRoundMail;
use App\Models\Submission;

/** The round that ends keeps its state. */
final class NewReviewRound extends DecisionRules
{
    public function stages(): array
    {
        return [WorkflowStage::Review];
    }

    public function mailToAuthors(Submission $submission): string
    {
        return NewReviewRoundMail::class;
    }

    public function filesFrom(): array
    {
        return [FileStage::ReviewRevision->value => true];
    }

    public function filesTo(): FileStage
    {
        return FileStage::ReviewFile;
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
