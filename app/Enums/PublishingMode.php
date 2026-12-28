<?php

namespace App\Enums;

/** How readers get to the content, stored in the field publishing_mode of the journal. */
enum PublishingMode: int
{
    case OpenAccess = 0;
    case Subscription = 1;

    /** The journal is not published with this installation. */
    case None = 2;
}
