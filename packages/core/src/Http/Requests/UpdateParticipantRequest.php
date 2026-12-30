<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Models\StageAssignment;

final class UpdateParticipantRequest extends ApiRequest
{
    public function rules(): array
    {
        /** @var StageAssignment $participant */
        $participant = $this->route('stageAssignment');
        $canLimit = $participant->userGroup->role_id->decides()
            && $this->user()->can('limitDecisions', [StageAssignment::class, $participant->submission]);

        return [
            'recommendOnly' => $canLimit ? ['boolean'] : ['prohibited'],
            'canChangeMetadata' => ['boolean'],
        ];
    }
}
