<?php

namespace Pkp\Core\Enums;

/** Whether a context collects a kind of metadata, and from whom. */
enum MetadataRequirement: string
{
    case Off = '0';

    /** Only the editorial team fills it in. */
    case Enabled = 'enable';

    /** The author is asked for it during submission. */
    case Requested = 'request';

    /** The author cannot submit without it. */
    case Required = 'require';

    public function isEnabled(): bool
    {
        return $this !== self::Off;
    }
}
