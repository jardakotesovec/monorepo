<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\UserGroup;
use App\Queries\BulkEmailRecipients;
use App\Support\CurrentJournal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class BulkEmailRecipientsRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
    {
        return [
            'copyToSender' => ['boolean'],
            'userGroupIds' => ['required', 'array'],
            'userGroupIds.*' => [
                'integer',
                Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $journal->id()),
                Rule::notIn($journal->get()->disable_bulk_email_user_groups ?? []),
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
        return app(BulkEmailRecipients::class)->of(app(CurrentJournal::class)->get(), $this->userGroupIds());
    }

    /** Whether the sender gets the message only because of the wish for a copy, and not with a role. */
    public function needsCopy(): bool
    {
        return $this->boolean('copyToSender') && ! $this->recipients()->whereKey($this->user()->id)->exists();
    }
}
