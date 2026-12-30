<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Queries\BulkEmailRecipients;
use Pkp\Core\Support\CurrentContext;

class BulkEmailRecipientsRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        return [
            'copyToSender' => ['boolean'],
            'userGroupIds' => ['required', 'array'],
            'userGroupIds.*' => [
                'integer',
                Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $context->id()),
                Rule::notIn($context->get()->disable_bulk_email_user_groups ?? []),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'userGroupIds.required' => __('api.emails.400.missingUserGroups'),
            'userGroupIds.*' => __('api.emails.403.notAllowedUserGroup'),
        ];
    }

    /** @return list<int> */
    public function userGroupIds(): array
    {
        return array_map(intval(...), array_values($this->validated('userGroupIds')));
    }

    /** @return Builder<User> */
    public function recipients(): Builder
    {
        return app(BulkEmailRecipients::class)->of(app(CurrentContext::class)->get(), $this->userGroupIds());
    }

    /** Whether the sender gets the message only because of the wish for a copy, and not with a role. */
    public function needsCopy(): bool
    {
        return $this->boolean('copyToSender') && ! $this->recipients()->whereKey($this->user()->id)->exists();
    }
}
