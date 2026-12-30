<?php

namespace Pkp\Core\Upgrade;

/** What a database holds before an upgrade. */
enum BaselineState
{
    /** Nothing was installed in it. */
    case Empty;

    /** Installed by another application of PKP. */
    case OtherApplication;

    /** Older than 3.3, or no version that we know. */
    case TooOld;

    /** 3.3, 3.4 or 3.5: the upgrade tools take it to 3.6 first, see LegacyStep. */
    case BeforeVersion36;

    /** The step to 3.6 has begun and did not reach its end. */
    case Unfinished;

    /** Version 3.6: the tables of the baseline, but no record of migrations. */
    case Version36;

    /** Migrations have run in it. */
    case Adopted;
}
