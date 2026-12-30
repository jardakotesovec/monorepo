<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Http\Requests\Concerns\NamesUserGroup;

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
