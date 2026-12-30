<?php

namespace Pkp\Core\Counter;

/** What is in a row of a report. */
enum ReportLevel
{
    /** All of the context. */
    case Platform;

    /** What a library would buy: the context if it is a periodical, or a book. */
    case Title;

    /** A part of a title, or a work that is in none. */
    case Item;
}
