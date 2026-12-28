<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\Journal;
use App\Queries\UserList;
use Illuminate\Validation\Rule;

final class ListUsersRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
            // Exactly this email address, username or ORCID iD.
            'identifier' => ['nullable', 'string', 'max:255'],
            'roles' => ['array', 'list'],
            'roles.*' => [$this->enumRule(Role::class)],
            'userGroupIds' => ['array', 'list'],
            'userGroupIds.*' => ['integer'],
            // Of the role that the other filters are about.
            'roleStatus' => ['in:current,ended'],
            'isDisabled' => ['boolean'],
            // Also accounts without any role here, as far as the user could change them. Not together with a filter for roles.
            'includeWithoutRole' => ['boolean'],
            // This account is left out.
            'exceptId' => ['integer'],
            'sort' => [Rule::in(['id', '-id', 'name', '-name', 'registeredAt', '-registeredAt'])],
        ];
    }

    public function list(Journal $journal): UserList
    {
        return new UserList(
            $journal,
            array_map(fn (string $name) => $this->enumCase(Role::class, $name), $this->validated('roles', [])),
            array_map(intval(...), $this->validated('userGroupIds', [])),
            $this->has('roleStatus') ? $this->input('roleStatus') === 'current' : null,
            $this->has('isDisabled') ? $this->boolean('isDisabled') : null,
            $this->validated('search'),
            $this->user()->can('manageUsers', $journal),
            $this->validated('sort', 'name'),
            $this->validated('identifier'),
            $this->boolean('includeWithoutRole') ? $this->user() : null,
            $this->has('exceptId') ? $this->integer('exceptId') : null,
        );
    }
}
