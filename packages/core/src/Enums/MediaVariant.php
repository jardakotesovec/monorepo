<?php

namespace Pkp\Core\Enums;

/** Media can be uploaded once for reading online and once for print or download. */
enum MediaVariant: string
{
    case Web = 'web';
    case HighResolution = 'high_resolution';
}
