<?php

namespace App\Models;

use App\Enums\CreditDegree;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** That a contributor has a CRediT role, and to which degree. */
final class ContributorCredit extends Pivot
{
    protected $table = 'credit_contributor_roles';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['credit_degree' => CreditDegree::class];
    }
}
