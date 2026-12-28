<?php

namespace App\Http\Requests\Concerns;

use App\Enums\FileStage;
use App\Models\Model;
use App\Models\SubmissionFile;
use Closure;
use Illuminate\Validation\Rule;

/**
 * For requests that put a file into a stage: `fileStage` and the id of what the
 * file is attached to there, e.g. `reviewRoundId`.
 */
trait NamesFileOwner
{
    use FindsFileOwner;

    /** @return list<FileStage> the stages that can be chosen */
    abstract protected function stages(): array;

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

        foreach (self::OWNERS as $name => $class) {
            $isOwner = $this->stage()?->ownerClass() === $class;
            $rules[$name] = ['bail', Rule::requiredIf($isOwner), Rule::prohibitedIf(! $isOwner), 'integer', $this->ownerExists(...)];
        }

        return $rules;
    }

    private function ownerExists(string $attribute, mixed $value, Closure $fail): void
    {
        $owner = $this->owner();

        if ($owner === null) {
            $fail($attribute === 'reviewRoundId' ? 'api.submissionFiles.400.reviewRoundSubmissionNotMatch' : 'validation.exists')->translate();
        } elseif ($owner instanceof SubmissionFile && ! $owner->supportsDependentFiles()) {
            $fail('api.submissionFiles.422.noDependentFiles')->translate();
        }
    }
}
