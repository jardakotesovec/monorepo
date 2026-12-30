<?php

namespace App\Http\Requests\Subscriptions;

use Illuminate\Support\Str;
use Illuminate\Validation\Validator;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Context as Journal;

final class SaveSubscriptionPoliciesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->fieldRules(Journal::class, $this->journal()->formLocales(), SettingsGroup::all()['subscriptions']->has(...)),
            'numMonthsBeforeSubscriptionExpiryReminder' => ['nullable', 'integer', 'between:0,12'],
            'numMonthsAfterSubscriptionExpiryReminder' => ['nullable', 'integer', 'between:0,12'],
            'numWeeksBeforeSubscriptionExpiryReminder' => ['nullable', 'integer', 'between:0,3'],
            'numWeeksAfterSubscriptionExpiryReminder' => ['nullable', 'integer', 'between:0,3'],
        ];
    }

    /** @return list<\Closure> Subscribers must be able to reach somebody. */
    public function after(): array
    {
        return [function (Validator $validator) {
            foreach (['subscription_name', 'subscription_email', 'subscription_mailing_address'] as $field) {
                $name = Str::camel($field);

                if (blank($this->has($name) ? $this->input($name) : $this->journal()->getAttribute($field))) {
                    $validator->errors()->add($name, __('validation.required', ['attribute' => $name]));
                }
            }
        }];
    }

    private function journal(): Journal
    {
        return $this->route('context');
    }
}
