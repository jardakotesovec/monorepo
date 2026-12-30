<?php

namespace Pkp\Core\Http\Resources\Concerns;

use Pkp\Core\Files\ProfileImages;

/** What an account says about its person. */
trait DescribesPerson
{
    protected function person(): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'name' => $this->resource->name(),
            'email' => $this->email,
            'phone' => $this->phone,
            'mailingAddress' => $this->mailing_address,
            'billingAddress' => $this->billing_address,
            'country' => $this->country,
            'url' => $this->url,
            /** @var list<string> */
            'locales' => $this->locales ?? [],
            ...$this->fields(),
            'profileImageUrl' => app(ProfileImages::class)->url($this->resource),
        ];
    }
}
