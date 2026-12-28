<?php

namespace OaiJats;

use App\Extensions\Contracts\OaiFormat;
use App\Fields\Field;
use App\Plugins\Plugin;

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
