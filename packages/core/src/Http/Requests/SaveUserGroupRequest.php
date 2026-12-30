<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\UserGroup;

final class SaveUserGroupRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isOnMasthead' => 'masthead'];

    public function rules(): array
    {
        return [
            ...$this->fieldRules(UserGroup::class),
            // The role of a group stays, because people were given the group for what it allows.
            'role' => $this->group() ? ['prohibited'] : ['required', $this->enumRule(array_values(
                array_filter(Role::cases(), fn (Role $role) => $role !== Role::SiteAdmin),
            ))],
            'permitSelfRegistration' => ['boolean'],
            'permitMetadataEdit' => ['boolean'],
            'permitSettings' => ['boolean'],
            'isOnMasthead' => ['boolean'],
            'stages' => ['array', 'list'],
            'stages.*' => ['distinct', $this->enumRule(WorkflowStage::configurable())],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $role = $this->role();
            $refused = array_keys(array_filter([
                'permitSelfRegistration' => $this->boolean('permitSelfRegistration') && ! $role->allowsSelfRegistration(),
                'permitSettings' => $this->boolean('permitSettings') && $role !== Role::Manager,
                'permitMetadataEdit' => $this->has('permitMetadataEdit') && ! $this->boolean('permitMetadataEdit') && $role === Role::Manager,
                'recommendOnly' => $this->boolean('recommendOnly') && ! in_array($role, [Role::Manager, Role::SectionEditor], true),
            ]));

            foreach ($refused as $property) {
                $validator->errors()->add($property, __('account.roleNotPossible'));
            }

            if (array_udiff($this->stages() ?? [], $role->possibleStages(), fn ($a, $b) => $a->value <=> $b->value)) {
                $validator->errors()->add('stages', __('account.stageNotPossible'));
            }
        }];
    }

    public function changes(): array
    {
        return [
            ...Arr::except(parent::changes(), ['role', 'stages']),
            ...$this->group() ? [] : ['role_id' => $this->role()],
        ];
    }

    /** @return list<WorkflowStage>|null null if they stay as they are */
    public function stages(): ?array
    {
        return $this->has('stages')
            ? array_map(fn (string $name) => $this->enumCase(WorkflowStage::class, $name), $this->validated('stages'))
            : null;
    }

    private function role(): Role
    {
        return $this->group()->role_id ?? $this->enumCase(Role::class, $this->input('role'));
    }

    private function group(): ?UserGroup
    {
        return $this->route('userGroup');
    }
}
