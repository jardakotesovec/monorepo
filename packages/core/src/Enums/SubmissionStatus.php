<?php

namespace Pkp\Core\Enums;

/** State of the submission as a whole. It follows from the states of its publications. */
enum SubmissionStatus: int
{
    case Queued = 1;
    case Published = 3;
    case Declined = 4;
    case Scheduled = 5;
}
