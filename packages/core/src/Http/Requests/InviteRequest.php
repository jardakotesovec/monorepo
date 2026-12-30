<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Support\CurrentContext;

/**
 * Asks somebody to take roles in the context: a person of the context by
 * `userId`, anybody else by `email`.
 */
final class InviteRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        $locales = Site::current()->locales();

        return [
            'userId' => ['required_without:email', 'prohibits:email', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->account() === null) {
                    $fail('validation.exists')->translate();
                }
            }],
            'email' => ['required_without:userId', 'string', 'email', 'max:255'],
            'userGroups' => ['required', 'array', 'list'],
            'userGroups.*' => [Rule::array(['userGroupId', 'startDate', 'endDate', 'isOnMasthead'])],
            'userGroups.*.userGroupId' => ['required', 'integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $context->id())],
            'userGroups.*.startDate' => ['nullable', 'date_format:Y-m-d'],
            'userGroups.*.endDate' => ['nullable', 'date_format:Y-m-d', 'after:today', 'after:userGroups.*.startDate'],
            'userGroups.*.isOnMasthead' => ['nullable', 'boolean'],
            // Suggestions for the new account. The person can change them.
            ...collect(['givenName', 'familyName', 'affiliation'])->flatMap(fn (string $name) => [
                $name => ['nullable', Rule::array($locales)],
                "$name.*" => ['nullable', 'string', 'max:255'],
            ]),
            'country' => ['nullable', new CountryCode],
            // Instead of the text of the template.
            'message' => ['nullable', Rule::array(['subject', 'body'])],
            'message.subject' => ['required_with:message', 'string', 'max:255'],
            'message.body' => ['required_with:message', 'string', 'max:50000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $account = $this->account()) {
                return;
            }

            if ($account->disabled) {
                $validator->errors()->add($this->has('userId') ? 'userId' : 'email', __('grid.user.disableReasonDescription'));
            }

            $present = $account->memberships()->notEnded()->pluck('user_group_id');

            foreach ($this->input('userGroups') as $index => $offer) {
                if ($present->contains((int) $offer['userGroupId'])) {
                    $validator->errors()->add("userGroups.$index.userGroupId", __('invitation.userRoleAssignment.validation.error.addUserRoles.userGroupAssignedToUser'));
                }
            }
        }];
    }

    public function recipient(): User|string
    {
        return $this->account() ?? $this->validated('email');
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return array_filter([
            'userGroupsToAdd' => array_map(fn (array $offer) => [
                'userGroupId' => (int) $offer['userGroupId'],
                'dateStart' => $offer['startDate'] ?? null,
                'dateEnd' => $offer['endDate'] ?? null,
                'masthead' => $offer['isOnMasthead'] ?? null,
            ], $this->validated('userGroups')),
            // Names of an account are the business of its owner.
            ...$this->account() ? [] : [
                'givenName' => $this->validated('givenName'),
                'familyName' => $this->validated('familyName'),
                'affiliation' => $this->validated('affiliation'),
                'userCountry' => $this->validated('country'),
            ],
        ]);
    }

    private function account(): ?User
    {
        return once(fn () => $this->has('userId')
            ? User::query()->ofContext($this->route('context'))->find($this->integer('userId'))
            : User::findByEmail($this->string('email')->value()));
    }
}
