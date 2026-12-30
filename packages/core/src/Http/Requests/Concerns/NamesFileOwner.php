<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Closure;
use Illuminate\Validation\Rule;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Files\FileOwners;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;

/**
 * For requests that put a file into a stage: `fileStage` and the id of what the
 * file is attached to there, e.g. `reviewRoundId`.
 */
trait NamesFileOwner
{
    use FindsFileOwner;

    /** @return list<FileStage> the stages that can be chosen */
    abstract protected function stages(): array;

    /** @return list<FileStage> */
    private function ofReviews(): array
    {
        return array_merge(...array_map(fn (WorkflowStage $stage) => [$stage->filesForReview(), $stage->revisions()], WorkflowStage::reviews()));
    }

    public function stage(): ?FileStage
    {
        return $this->enumCase(FileStage::class, $this->input('fileStage'));
    }

    public function owner(): ?Model
    {
        return once(fn () => $this->findOwner($this->stage()));
    }

    /** @return array<string, list<mixed>> */
    protected function stageRules(): array
    {
        $rules = ['fileStage' => ['required', $this->enumRule($this->stages())]];

        foreach (FileOwners::all() as $name => $class) {
            $isOwner = $this->stage()?->ownerClass() === $class;
            $rules[$name] = ['bail', Rule::requiredIf($isOwner), Rule::prohibitedIf(! $isOwner), 'integer', $this->ownerExists(...)];
        }

        return $rules;
    }

    private function ownerExists(string $attribute, mixed $value, Closure $fail): void
    {
        $owner = $this->owner();

        if ($owner === null || ($owner instanceof ReviewRound && $owner->stage_id !== $this->stage()->workflowStage())) {
            $fail($attribute === 'reviewRoundId' ? 'api.submissionFiles.400.reviewRoundSubmissionNotMatch' : 'validation.exists')->translate();
        } elseif ($owner instanceof SubmissionFile && ! $owner->supportsDependentFiles()) {
            $fail('api.submissionFiles.422.noDependentFiles')->translate();
        }
    }
}
