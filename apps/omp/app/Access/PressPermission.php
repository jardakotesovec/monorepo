<?php

namespace App\Access;

/** What only a press has to permit. PressServiceProvider says which roles have it. */
enum PressPermission: string
{
    /** Which books stand first in the catalog, and which are new releases. */
    case ManageCatalog = 'manageCatalog';

    /** The payments of readers for files. */
    case ManageSales = 'manageSales';
}
