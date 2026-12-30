<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/**
 * What an export can be about, see Export::selects(). CommonSelection has what there is everywhere. An application or a plugin
 * that exports something else has an enum of its own.
 */
interface Selection
{
    /** Its name in the API, e.g. "submissions". */
    public function name(): string;

    /** @return Builder<covariant Model> all of them, the newest first */
    public function of(Context $context): Builder;

    /** @return class-string<Choices> the list to choose from. The container makes it */
    public function choices(): string;
}
