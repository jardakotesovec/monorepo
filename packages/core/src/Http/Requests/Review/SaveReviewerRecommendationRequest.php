<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Support\Arr;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewerRecommendation;

final class SaveReviewerRecommendationRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isActive' => 'status'];

    public function rules(): array
    {
        return [
            ...$this->fieldRules(ReviewerRecommendation::class),
            'type' => [$this->isMethod('POST') ? 'required' : 'filled', $this->enumRule(RecommendationType::class)],
            'isActive' => ['boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        return [
            ...Arr::except(parent::changes(), 'type'),
            ...$this->has('type') ? ['type' => $this->enumCase(RecommendationType::class, $this->validated('type'))] : [],
        ];
    }
}
