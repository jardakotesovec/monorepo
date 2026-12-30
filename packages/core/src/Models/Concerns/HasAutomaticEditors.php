<?php

namespace Pkp\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Models\AutomaticAssignment;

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
