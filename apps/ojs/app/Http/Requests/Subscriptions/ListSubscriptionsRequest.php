<?php

namespace App\Http\Requests\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Queries\SubscriptionList;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\Context as Journal;

final class ListSubscriptionsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'isInstitutional' => ['boolean'],
            'typeIds' => ['array', 'list'],
            'typeIds.*' => ['integer'],
            'status' => [$this->enumRule(SubscriptionStatus::class)],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function list(Journal $journal): SubscriptionList
    {
        return new SubscriptionList(
            $journal,
            $this->has('isInstitutional') ? $this->boolean('isInstitutional') : null,
            array_map(intval(...), $this->validated('typeIds', [])),
            $this->enumCase(SubscriptionStatus::class, $this->validated('status')),
            $this->validated('search'),
        );
    }
}
