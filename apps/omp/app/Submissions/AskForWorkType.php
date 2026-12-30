<?php

namespace App\Submissions;

use App\Enums\WorkType;
use Illuminate\Support\Str;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Submission;
use Pkp\Core\Submissions\StartQuestions;

/** An author says at the start whether it is a monograph or an edited volume. */
final class AskForWorkType extends StartQuestions
{
    public function rules(ApiRequest $request): array
    {
        return ['workType' => [$request->enumRule(WorkType::choices())]];
    }

    public function answers(ApiRequest $request): array
    {
        return $request->has('workType') ? ['work_type' => $request->enumCase(WorkType::class, $request->input('workType'))] : [];
    }

    public function answersOf(Submission $submission): array
    {
        return ['workType' => Str::camel($submission->getAttribute('work_type')->name)];
    }
}
