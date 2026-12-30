<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\Auth\PasswordMessages;
use Pkp\Core\Http\Requests\Concerns\DescribesPerson;
use Pkp\Core\Models\User;
use Pkp\Core\Rules\UnusedEmail;
use Pkp\Core\Rules\Username;
use Pkp\Core\Support\CurrentContext;

/** An account made or changed by a manager. */
final class SaveUserRequest extends ApiRequest
{
    use DescribesPerson;
    use PasswordMessages;

    public function rules(CurrentContext $context): array
    {
        $user = $this->account();

        return [
            ...$this->personRules(),
            'email' => ['bail', $user ? 'filled' : 'required', 'string', 'email', 'max:255', new UnusedEmail($user)],
            // Without one the person chooses their own with the link in the mail.
            'password' => ['nullable', 'string', Password::default()],
            'mustChangePassword' => ['boolean'],
            // All the roles in this context. Others end.
            'userGroupIds' => [$user ? 'filled' : 'required', 'array', 'list'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists('user_groups', 'user_group_id')->where('context_id', $context->id())],
            // Those of them with which the person is listed on the masthead. By default as each role says.
            'mastheadUserGroupIds' => ['array', 'list'],
            'mastheadUserGroupIds.*' => ['integer', 'distinct', 'in_array:userGroupIds.*'],
            ...$user ? [] : [
                'username' => ['bail', 'required', 'string', new Username],
                'notify' => ['boolean'],
            ],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->requireGivenNames($validator, $this->account())];
    }

    /** @return list<int>|null null if the roles stay as they are */
    public function userGroupIds(): ?array
    {
        return $this->ids('userGroupIds');
    }

    /** @return list<int>|null null if nothing is said about the masthead */
    public function mastheadUserGroupIds(): ?array
    {
        return $this->ids('mastheadUserGroupIds');
    }

    /** Without the password and the roles, which have a meaning of their own. */
    public function changes(): array
    {
        return Arr::except(parent::changes(), ['password', 'user_group_ids', 'masthead_user_group_ids', 'notify']);
    }

    /** @return list<int>|null */
    private function ids(string $property): ?array
    {
        return $this->has($property) ? array_map(intval(...), $this->validated($property)) : null;
    }

    private function account(): ?User
    {
        return $this->route('user');
    }

    public function messages(): array
    {
        return $this->passwordMessages();
    }
}
