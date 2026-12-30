<?php

namespace App\Models;

use Pkp\Core\Models\Model;

/** A book that is called new in the catalog, a series or a category. See Shelf. */
final class NewRelease extends Model
{
    protected $primaryKey = 'new_release_id';
}
