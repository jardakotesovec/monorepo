<?php

namespace App\Models\Concerns;

use App\Models\AutomaticAssignment;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A section or category whose new submissions go to certain editors. */
trait HasAutomaticEditors
{
    /** @return MorphMany<AutomaticAssignment, $this> */
    public function automaticAssignments(): MorphMany
    {
        return $this->morphMany(AutomaticAssignment::class, 'area', 'assoc_type', 'assoc_id');
    }

    /**
     * Those that count, with who it is.
     *
     * @return MorphMany<AutomaticAssignment, $this>
     */
    public function automaticEditors(): MorphMany
    {
        return $this->automaticAssignments()->inForce()->with('user', 'userGroup');
    }
}
