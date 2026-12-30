<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Support\CurrentContext;

/** `options` is a list with the texts of each option by language. The whole list is replaced. */
final class SaveReviewFormElementRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isRequired' => 'required', 'isForAuthor' => 'included'];

    public function rules(CurrentContext $context): array
    {
        $locales = $context->get()->formLocales();

        return [
            ...$this->fieldRules(ReviewFormElement::class, only: ['question', 'description']),
            'type' => [$this->isMethod('POST') ? 'required' : 'filled', $this->enumRule(ReviewFormElementType::class)],
            'isRequired' => ['boolean'],
            'isForAuthor' => ['boolean'],
            'options' => ['nullable', 'array', 'list'],
            'options.*' => ['required', Rule::array($locales)],
            "options.*.$locales[0]" => ['required'],
            'options.*.*' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $present = $this->route('element');
            $options = $this->has('options') ? $this->input('options') : $present?->options();

            if ($validator->errors()->isEmpty() && $this->type()->hasOptions() && ! $options) {
                $validator->errors()->add('options', __('manager.reviewFormElements.form.optionsRequired'));
            }
        }];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        return [
            ...Arr::except(parent::changes(), ['type', 'options']),
            ...$this->has('type') ? ['element_type' => $this->type()] : [],
            ...$this->optionsByLocale(),
        ];
    }

    private function type(): ReviewFormElementType
    {
        return $this->enumCase(ReviewFormElementType::class, $this->input('type')) ?? $this->route('element')->element_type;
    }

    /** @return array{possible_responses?: array<string, list<string>|null>} */
    private function optionsByLocale(): array
    {
        $options = $this->type()->hasOptions() ? $this->validated('options') : [];

        if ($options === null) {
            return [];
        }

        $texts = [];

        foreach (app(CurrentContext::class)->get()->formLocales() as $locale) {
            $translated = array_map(fn (array $option) => $option[$locale] ?? '', $options);
            // An option without a translation has to keep its place.
            $texts[$locale] = array_filter($translated, filled(...)) === [] ? null : $translated;
        }

        return ['possible_responses' => $texts];
    }
}
