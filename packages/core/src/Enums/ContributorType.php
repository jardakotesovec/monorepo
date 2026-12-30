<?php

namespace Pkp\Core\Enums;

/** Who is behind a line in the list of contributors. */
enum ContributorType: string
{
    case Person = 'PERSON';
    case Organization = 'ORGANIZATION';

    /** Shown to readers as "Anonymous". */
    case Anonymous = 'ANONYMOUS';
}
