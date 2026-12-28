<?php

namespace App\Http\Requests\Subscriptions;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\DescribesSubscription;
use App\Http\Requests\Concerns\TakesReturnUrl;

final class BuySubscriptionRequest extends ApiRequest
{
    use DescribesSubscription, TakesReturnUrl;

    public function rules(): array
    {
        return [...$this->subscriptionRules(), ...$this->returnUrlRules()];
    }
}
