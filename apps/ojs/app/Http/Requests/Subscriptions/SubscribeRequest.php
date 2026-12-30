<?php

namespace App\Http\Requests\Subscriptions;

use App\Http\Requests\Concerns\DescribesSubscription;
use App\Models\SubscriptionType;
use Illuminate\Foundation\Http\FormRequest;

/** The form on the page of the journal. There is one for persons and one for institutions. */
final class SubscribeRequest extends FormRequest
{
    use DescribesSubscription {
        type as private offeredType;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->subscriptionRules();
    }

    /** Only a type of the kind that the form is for. */
    public function type(): ?SubscriptionType
    {
        $type = $this->offeredType();

        return $type?->institutional === ($this->route('kind') === 'institutional') ? $type : null;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'typeId' => __('user.subscriptions.form.typeId'),
            'membership' => __('user.subscriptions.form.membership'),
            'institution.name' => __('user.subscriptions.form.institutionName'),
            'institution.mailingAddress' => __('user.subscriptions.form.institutionMailingAddress'),
            'institution.domain' => __('user.subscriptions.form.domain'),
            'institution.ipRanges' => __('user.subscriptions.form.ipRange'),
            'institution.ipRanges.*' => __('user.subscriptions.form.ipRange'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['institution.name.required_with' => __('manager.subscriptions.form.institutionNameRequired')];
    }

    /** The ranges are typed one per line. */
    protected function prepareForValidation(): void
    {
        $institution = $this->input('institution');

        if (is_array($institution) && is_string($ranges = $institution['ipRanges'] ?? '')) {
            $this->merge(['institution' => [
                ...$institution,
                'ipRanges' => array_values(array_filter(array_map(trim(...), preg_split('/[\r\n,;]+/', $ranges)))),
            ]]);
        }
    }
}
