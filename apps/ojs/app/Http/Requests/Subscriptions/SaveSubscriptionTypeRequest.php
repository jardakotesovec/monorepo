<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\SubscriptionFormat;
use App\Models\SubscriptionType;
use Closure;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Rules\CurrencyCode;

final class SaveSubscriptionTypeRequest extends ApiRequest
{
    protected const array ATTRIBUTES = [
        'currency' => 'currency_code_alpha',
        'isInstitutional' => 'institutional',
        'needsMembership' => 'membership',
        'isHidden' => 'disable_public_display',
    ];

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            ...$this->fieldRules(SubscriptionType::class),
            'cost' => [$required, 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => [$required, 'string', new CurrencyCode],
            // In months. Null never expires.
            'duration' => ['nullable', 'integer', 'min:1', 'max:1200'],
            'format' => [$required, $this->enumRule(SubscriptionFormat::class)],
            'isInstitutional' => ['boolean', $this->staysTheSame(...)],
            'needsMembership' => ['boolean'],
            'isHidden' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cost.decimal' => __('manager.subscriptionTypes.form.costNumeric'),
            'cost.min' => __('manager.subscriptionTypes.form.costNumeric'),
            'duration.integer' => __('manager.subscriptionTypes.form.durationNumeric'),
            'duration.min' => __('manager.subscriptionTypes.form.durationNumeric'),
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        $changes = parent::changes();

        if (isset($changes['format'])) {
            $changes['format'] = $this->enumCase(SubscriptionFormat::class, $changes['format']);
        }

        return $changes;
    }

    /** Its subscriptions would belong to nobody. */
    private function staysTheSame(string $attribute, mixed $value, Closure $fail): void
    {
        $type = $this->route('subscriptionType');

        if ($type !== null && $type->institutional !== filter_var($value, FILTER_VALIDATE_BOOL) && $type->subscriptions()->exists()) {
            $fail('manager.subscriptionTypes.form.institutionalValid')->translate();
        }
    }
}
