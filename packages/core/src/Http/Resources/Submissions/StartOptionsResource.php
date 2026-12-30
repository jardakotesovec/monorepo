<?php

namespace Pkp\Core\Http\Resources\Submissions;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Queries\RegistrationOffer;
use Pkp\Core\Submissions\StartOptions;

/** @mixin Context */
final class StartOptionsResource extends Resource
{
    public function __construct(Context $context, private readonly StartOptions $options)
    {
        parent::__construct($context);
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
