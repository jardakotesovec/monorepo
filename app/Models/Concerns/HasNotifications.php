<?php

namespace App\Models\Concerns;

use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A model that users get notifications about. No foreign key deletes them together with the model. */
trait HasNotifications
{
    /** @return MorphMany<UserNotification, $this> */
    public function notifications(): MorphMany
    {
        return $this->morphMany(UserNotification::class, 'owner', 'assoc_type', 'assoc_id');
    }
}
