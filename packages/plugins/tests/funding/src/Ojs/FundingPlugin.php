<?php

namespace Funding\Ojs;

use App\Events\JatsComposing;
use Funding\FundingPlugin as SharedPlugin;

/** Only articles have JATS XML. */
final class FundingPlugin extends SharedPlugin
{
    public function boot(): void
    {
        parent::boot();

        $this->listen(JatsComposing::class, AddToJats::class);
    }
}
