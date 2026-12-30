<?php

namespace App\Press;

use App\Sales\FileAccess;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context as Press;

final class FeaturesOfPresses extends ContextFeatures
{
    public function __construct(PublicIdentifiers $identifiers, private readonly FileAccess $access)
    {
        parent::__construct($identifiers);
    }

    public function of(Press $press): array
    {
        return [
            ...parent::of($press),
            'payments' => $press->payments_enabled,
            // Whether readers can buy files, as the settings for payments are complete.
            'sales' => $this->access->canSell($press),
        ];
    }
}
