<?php

namespace App\Models;

use Pkp\Core\Models\Model;

/** A book that stands before the others in the catalog, a series or a category. See Shelf. */
final class Feature extends Model
{
    protected $primaryKey = 'feature_id';
}
