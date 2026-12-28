<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NamesUserGroup;

final class ListParticipantCandidatesRequest extends ListRequest
{
    use NamesUserGroup;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'userGroupId' => ['required', $this->isAssignable()],
            // Words of names, affiliations and interests.
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
