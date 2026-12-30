<?php

namespace App\Http\Requests\Payments\Concerns;

use Closure;
use Pkp\Core\Routing\Page;

/** Where the user goes on after paying: a path on this site. */
trait TakesReturnUrl
{
    /** @return array<string, list<mixed>> */
    protected function returnUrlRules(): array
    {
        return ['returnUrl' => ['nullable', 'string', 'max:2000', function (string $attribute, mixed $value, Closure $fail) {
            if (Page::local($value) === null) {
                $fail('validation.url')->translate();
            }
        }]];
    }
}
