<?php

namespace App\Http\Resources\Submissions;

use App\Http\Resources\Resource;
use App\Models\Journal;
use App\Models\UserGroup;
use App\Queries\RegistrationOffer;
use App\Submissions\StartOptions;
use Illuminate\Http\Request;

/** @mixin Journal */
final class StartOptionsResource extends Resource
{
    public function __construct(Journal $journal, private readonly StartOptions $options)
    {
        parent::__construct($journal);
    }

    public function toArray(Request $request): array
    {
        $obstacle = $this->options->obstacle();

        return [
            'canStart' => $obstacle === null,
            'obstacle' => $obstacle ? ['code' => $obstacle->reason, 'message' => $obstacle->getMessage()] : null,
            'introduction' => $this->begin_submission_help,
            'submissionChecklist' => $this->submission_checklist->isEmpty() ? null : $this->submission_checklist,
            'asksForPrivacyConsent' => RegistrationOffer::hasPrivacyStatement($this->resource),
            'defaultLocale' => $this->resource->defaultSubmissionLocale(),
            ...WizardResource::choices($this->resource, $this->options->sections()),
            'userGroups' => $this->options->userGroups()->map(fn (UserGroup $group) => [
                'id' => $group->id,
                'name' => $group->name,
                'role' => $this->enum($group->role_id),
            ])->values(),
        ];
    }
}
