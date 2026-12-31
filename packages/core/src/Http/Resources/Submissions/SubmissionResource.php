<?php

namespace Pkp\Core\Http\Resources\Submissions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Submissions\ChangeSubmissionLanguage;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Routing\Page;
use Pkp\Core\Submissions\StageNotices;
use Pkp\Core\Submissions\StartQuestions;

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
        $summary = SubmissionSummaryResource::describe($this->resource);
        $reviewed = $summary['reviewRound'] ? $this->resource->reviewRounds->pluck('stage_id')->all() : [];

        return [
            ...$summary,
            'languageName' => Languages::name($this->resource->locale),
            ...app(StartQuestions::class)->answersOf($this->resource),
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
                // Only those that the user may see.
                'hasRounds' => in_array($stage, $reviewed, true),
                'can' => [
                    'view' => $access->has(SubmissionPermission::View, $stage),
                    'viewWorkflow' => $access->has(SubmissionPermission::ViewWorkflow, $stage),
                ],
            ], WorkflowStage::configurable()),
            // Where it goes when it returns to the workflow.
            'stageBeforeDone' => $this->stage_id === WorkflowStage::Done
                ? $this->enum(app(Decisions::class)->rulesOf(DecisionType::ReturnToWorkflow)->nextStage($this->resource))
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

    /** @return array{url: ?string, previewUrl: ?string} the page of a version, of which only one can be there. That of the current one has the address of the work */
    private static function addresses(Submission $submission, Publication $publication): array
    {
        $isVisible = Gate::allows('preview', $publication->setRelation('submission', $submission));
        $page = $isVisible ? $publication->url() : null;

        return $publication->isPublished() ? ['url' => $page, 'previewUrl' => null] : ['url' => null, 'previewUrl' => $page];
    }
}
