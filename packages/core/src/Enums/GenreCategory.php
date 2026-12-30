<?php

namespace Pkp\Core\Enums;

/** Decides which metadata a file of the genre can have. */
enum GenreCategory: int
{
    case Document = 1;
    case Artwork = 2;
    case Supplementary = 3;
}
