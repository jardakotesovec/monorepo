<?php

namespace App\Enums;

use Pkp\Core\Activity\LogEvent;

/**
 * What happened to a publication format, in the history of its submission. The numbers are those of version 3, the two of
 * metadata as they were mistyped there.
 *
 * It also had 268435464 and 268435465, for a description that was approved or not any more. SubmissionLogEvent has them too,
 * for a new version and the copyright, so such old entries have that type here. Their text is stored with them and is right.
 */
enum FormatEvent: int implements LogEvent
{
    // Only in old entries
    case CatalogEntryUpdated = 2268435472;
    case FormatMetadataUpdated = 68435473;

    case FormatCreated = 268435474;
    case FormatRemoved = 268435475;
    case FormatMadeAvailable = 268435476;
    case FormatMadeUnavailable = 268435477;

    public function message(): string
    {
        return match ($this) {
            self::CatalogEntryUpdated => 'submission.event.catalogMetadataUpdated',
            self::FormatMetadataUpdated => 'submission.event.publicationMetadataUpdated',
            self::FormatCreated => 'submission.event.publicationFormatCreated',
            self::FormatRemoved => 'submission.event.publicationFormatRemoved',
            self::FormatMadeAvailable => 'submission.event.publicationFormatMadeAvailable',
            self::FormatMadeUnavailable => 'submission.event.publicationFormatMadeUnavailable',
        };
    }
}
