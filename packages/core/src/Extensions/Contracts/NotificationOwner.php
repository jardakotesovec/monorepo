<?php

namespace Pkp\Core\Extensions\Contracts;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Context;

/** What notifications can be about, beside submissions and what belongs to them. */
interface NotificationOwner
{
    /** @return class-string<Model> also in ApplicationDefinition::models() */
    public function model(): string;

    /**
     * Load what the texts of the notifications need.
     *
     * @param  Collection<int, covariant Model>  $owners
     */
    public function load(Collection $owners): void;

    /** Where the notification leads to. */
    public function url(Model $owner, Context $context): string;
}
