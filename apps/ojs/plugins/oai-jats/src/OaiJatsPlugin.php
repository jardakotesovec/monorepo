<?php

namespace OaiJats;

use Pkp\Core\Extensions\Contracts\OaiFormat;
use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\Plugin;

final class OaiJatsPlugin extends Plugin
{
    public static function settings(): array
    {
        return [
            Field::boolean('force_jats_template')->label('plugins.oaiMetadataFormats.oaiJats.forceJatsTemplate'),
        ];
    }

    public function boot(): void
    {
        $this->extend(OaiFormat::class, JatsFormat::class);
    }
}
