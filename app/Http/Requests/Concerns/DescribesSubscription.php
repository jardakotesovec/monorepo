<?php

namespace App\Http\Requests\Concerns;

use App\Http\Requests\Subscriptions\SubscriberRules;
use App\Models\Journal;
use App\Models\SubscriptionType;
use Closure;
use Illuminate\Validation\Validator;

/** What somebody tells who subscribes, for themselves or for an institution. The same in the API and in the form. */
trait DescribesSubscription
{
    /** @return array<string, list<mixed>> */
    protected function subscriptionRules(): array
    {
        return [
            'typeId' => ['required', 'integer', function (string $attribute, mixed $value, Closure $fail) {
                if ($this->type() === null) {
                    $fail('payment.error.notOffered')->translate();
                }
            }],
            'membership' => ['nullable', 'string', 'max:40'],
            'institution' => ['array'],
            'institution.name' => ['required_with:institution', 'string', 'max:255'],
            'institution.mailingAddress' => ['nullable', 'string', 'max:255'],
            'institution.domain' => SubscriberRules::domain(),
            'institution.ipRanges' => ['array', 'list', 'max:50'],
            'institution.ipRanges.*' => ['string', 'max:40', SubscriberRules::ipRange(...)],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $type = $this->type();

            if ($type->membership && blank($this->input('membership'))) {
                $validator->errors()->add('membership', __('manager.subscriptions.form.membershipRequired'));
            }

            if ($type->institutional && ! $this->filled('institution')) {
                $validator->errors()->add('institution', __('manager.subscriptions.form.institutionNameRequired'));
            } elseif ($type->institutional && $type->format->includesOnlineAccess() && blank($this->input('institution.domain')) && blank($this->input('institution.ipRanges'))) {
                $validator->errors()->add('institution.domain', __('manager.subscriptions.form.domainIPRangeRequired'));
            }
        }];
    }

    public function type(): ?SubscriptionType
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');

        return once(fn () => is_numeric($this->input('typeId')) ? $journal->subscriptionTypes()->getQuery()->publiclyOffered()->find((int) $this->input('typeId')) : null);
    }

    /** @return array{name: string, mailing_address: string|null, domain: string|null, ip_ranges: list<string>}|null */
    public function institution(): ?array
    {
        return $this->type()?->institutional ? [
            'name' => $this->validated('institution.name'),
            'mailing_address' => $this->validated('institution.mailingAddress'),
            'domain' => $this->validated('institution.domain'),
            'ip_ranges' => $this->validated('institution.ipRanges', []),
        ] : null;
    }
}
