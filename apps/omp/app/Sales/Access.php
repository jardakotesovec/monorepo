<?php

namespace App\Sales;

/** What a reader can do with a file of a publication format, see FileAccess. */
enum Access
{
    /** Read it. */
    case Open;
    /** Sign in, to read or to buy it. */
    case SignIn;
    case Buy;
    /** Nobody can have it. That it exists is not public. */
    case Closed;
}
