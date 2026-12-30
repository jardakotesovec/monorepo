<?php

namespace Pkp\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Models\UserNotification;

/** A model that users get notifications about. No foreign key deletes them together with the model. */
trait HasNotifications
{
    /** @return MorphMany<UserNotification, $this> */
    public function notifications(): MorphMany
    {
        return $this->morphMany(UserNotification::class, 'owner', 'assoc_type', 'assoc_id');
    }
}
