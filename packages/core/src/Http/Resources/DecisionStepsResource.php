<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Http\Resources\Review\LetterDraft;
use Pkp\Core\Mail\Decisions\RecommendationMade;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * All that an editor can add to a decision: a form for each part that is not
 * null. The answers go to POST …/decisions.
 *
 * @property PossibleDecision $resource
 */
final class DecisionStepsResource extends Resource
{
    public function toArray(Request $request): array
    {
        $rules = $this->resource->rules;
        $submission = $this->resource->submission;
        $title = (string) $submission->currentPublication?->fullTitle();
        $letters = $this->letters($request->user());

        return [
            ...new PossibleDecisionResource($this->resource)->toArray($request),
            'reviewRoundId' => $this->resource->round?->id,
            'completed' => [
                'label' => $rules->completedLabel(),
                // The usual text says that the authors were told.
                'description' => array_filter($letters) === []
                    ? __('editor.submission.decision.completed.nobodyNotified', ['title' => $title])
                    : $rules->completedDescription($title),
            ],
            'fee' => $this->resource->fee()?->toArray(),
            'letters' => $letters,
            'files' => $rules->filesTo() === null ? null : [
                /** @var string|null */
                'hint' => $rules->filesHint(),
                'fileStage' => $this->enum($rules->filesTo()),
                'lists' => $this->files($request->user()),
            ],
        ];
    }

    /** @return array<string, array<string, mixed>|null> */
    private function letters(User $editor): array
    {
        $rules = $this->resource->rules;
        $decision = $this->resource->draft($editor);
        $authors = $this->resource->authors();
        $editors = $this->resource->decidingEditors();
        $reviews = $editor->accessTo($this->resource->submission)->has(SubmissionPermission::ViewReviewerIdentity)
            ? $this->resource->reviews()
            : collect();
        $toAuthors = $rules->mailToAuthors($this->resource->submission);

        return [
            'authors' => $toAuthors === null || $authors->isEmpty() ? null : [
                /** @var string|null */
                'hint' => $rules->authorsHint(),
                'isRequired' => false,
                ...$this->letter(new $toAuthors($decision), $editor, $authors),
            ],
            // Each of them gets an email of their own, so the name is filled in when it is sent.
            'reviewers' => $reviews->isEmpty() ? null : [
                /** @var string|null */
                'hint' => $rules->reviewersHint(),
                'isRequired' => false,
                ...$this->letter(
                    $rules->mailToReviewer($decision, $reviews->first()->setRelation('submission', $this->resource->submission)),
                    $editor,
                    $reviews->pluck('reviewer'),
                    ['recipientName', 'recipientUsername'],
                ),
            ],
            'editors' => $editors->isEmpty() ? null : [
                /** @var string|null */
                'hint' => __('editor.submission.recommend.notifyEditors.description'),
                'isRequired' => true,
                ...$this->letter(new RecommendationMade($decision), $editor, $editors),
            ],
        ];
    }

    /**
     * @param  Collection<int, User>  $recipients
     * @param  list<string>  $differing  variables that are not the same for all recipients
     */
    private function letter(TemplateMail $mail, User $editor, Collection $recipients, array $differing = []): array
    {
        $submission = $this->resource->submission;

        return [
            'recipients' => $recipients->map(fn (User $user) => ['id' => $user->id, 'name' => $user->name()])->values(),
            ...LetterDraft::of($mail, $recipients->values()->all(), $editor, $submission->context, $differing),
            /** @var list<string> */
            'attachableFileStages' => array_map($this->enum(...), PossibleDecision::attachableStages($submission->stage_id)),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function files(User $editor): array
    {
        $files = $this->resource->files($editor)->groupBy(fn (SubmissionFile $file) => $file->file_stage->value);

        return collect($this->resource->rules->filesFrom())->map(fn (bool $selected, int $stage) => [
            'fileStage' => $this->enum(FileStage::from($stage)),
            'isSelected' => $selected,
            'files' => SubmissionFileResource::collection($files->get($stage, collect())),
        ])->values()->all();
    }
}
