<?php

namespace App\Http\Resources\Submissions;

use App\Access\SubmissionPermission;
use App\Actions\Submissions\ChangeSubmissionLanguage;
use App\Enums\DecisionType;
use App\Enums\WorkflowStage;
use App\Http\Resources\Resource;
use App\Localization\Languages;
use App\Models\Publication;
use App\Models\Submission;
use App\Routing\Page;
use App\Submissions\StageNotices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A submission with the list of its versions. SubmissionQuery::prepare() loads what is needed.
 *
 * @mixin Submission
 */
final class SubmissionResource extends Resource
{
    protected array $abilities = [
        'update', 'delete', 'changeLanguage', 'updateFunders', 'createVersion', 'sendToEditor', 'viewWorkflow', 'follow', 'viewActivityLog', 'viewAuthors', 'viewDetails', 'managePublicationFee',
    ];

    public function toArray(Request $request): array
    {
        $isComplete = Gate::allows('viewDetails', $this->resource);
        $can = $this->can()['can'];
        $access = $request->user()->accessTo($this->resource);
        $names = $this->versionNames();

        return [
            ...SubmissionSummaryResource::describe($this->resource),
            'languageName' => Languages::name($this->resource->locale),
            // The step of the wizard in which the author stopped.
            'wizardStep' => $this->resource->isDraft() ? $this->submission_progress : null,
            ...$isComplete ? $this->fields() : [],
            'publications' => $this->publications->values()->map(fn (Publication $publication, int $position) => [
                'id' => $publication->id,
                'status' => $this->enum($publication->status),
                'versionStage' => $this->enum($publication->version_stage),
                'versionMajor' => $publication->version_major,
                'versionMinor' => $publication->version_minor,
                'versionName' => $names[$position],
                'publicationDate' => $isComplete ? $publication->date_published?->toDateString() : null,
                ...self::addresses($this->resource, $publication),
            ]),
            'stages' => array_map(fn (WorkflowStage $stage) => [
                'stage' => $this->enum($stage),
                'label' => $stage->label(),
                'can' => [
                    'view' => $access->has(SubmissionPermission::View, $stage),
                    'viewWorkflow' => $access->has(SubmissionPermission::ViewWorkflow, $stage),
                ],
            ], WorkflowStage::configurable()),
            // Where it goes when it returns to the workflow.
            'stageBeforeDone' => $this->stage_id === WorkflowStage::Done
                ? $this->enum(DecisionType::ReturnToWorkflow->rules()->nextStage($this->resource))
                : null,
            // What is missing in the present stage.
            'notices' => new StageNotices($request->user())->of($this->resource),
            'can' => [
                ...$can,
                'submit' => $can['update'] && $this->resource->isDraft(),
                'changeLanguage' => $can['changeLanguage'] && ChangeSubmissionLanguage::isPossible($this->resource),
                'createVersion' => $can['createVersion'] && ! $this->resource->isDraft(),
                // Files of the submission to a message, see SubmissionFileRules::canCopy().
                'attachFiles' => $access->has(SubmissionPermission::ManageFiles),
            ],
        ];
    }

    /** @return list<string> versions without a stage are named by their day, so those of one day get a number as well */
    private function versionNames(): array
    {
        $count = [];

        return $this->publications->values()->map(function (Publication $publication) use (&$count) {
            $name = $publication->versionName();
            $count[$name] = ($count[$name] ?? 0) + 1;

            return $count[$name] === 1 ? $name : "$name #{$count[$name]}";
        })->all();
    }

    /** @return array{url: ?string, previewUrl: ?string} the page of a version, of which only one can be there */
    private static function addresses(Submission $submission, Publication $publication): array
    {
        $isVisible = Gate::allows('preview', $publication->setRelation('submission', $submission));
        $page = $isVisible ? Page::article($submission->journal, $publication) : null;

        return $publication->isPublished() ? ['url' => $page, 'previewUrl' => null] : ['url' => null, 'previewUrl' => $page];
    }
}
