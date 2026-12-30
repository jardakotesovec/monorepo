<?php

namespace Pkp\Core\Enums;

/** What a file in the library of a context is, stored in library_files.type. */
enum LibraryFileType: int
{
    case Contract = 1;
    case Marketing = 2;
    case Permission = 3;
    case Report = 4;
    case Other = 5;

    /** Is added to the name of a download, so that people know the kind of the file from it. */
    public function suffix(): string
    {
        return match ($this) {
            self::Contract => 'CON',
            self::Marketing => 'MAR',
            self::Permission => 'PER',
            self::Report => 'REP',
            self::Other => 'OTH',
        };
    }
}
