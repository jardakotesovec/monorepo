<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\ContributorRole;

final class SaveContributorRoleRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->fieldRules(ContributorRole::class),
            // Other systems were told what the contributors with this role did.
            'type' => $this->isMethod('POST') ? ['required', $this->enumRule(ContributorRoleType::class)] : ['prohibited'],
        ];
    }

    public function changes(): array
    {
        $changes = Arr::except(parent::changes(), 'type');

        return $this->isMethod('POST')
            ? [...$changes, 'contributor_role_identifier' => $this->enumCase(ContributorRoleType::class, $this->validated('type'))]
            : $changes;
    }
}
