<?php

use Illuminate\Database\Migrations\Migration;
use Pkp\Core\Upgrade\TableRepair;

/** See 2026_03_01_000002 in packages/core. */
return new class extends Migration
{
    public function up(): void
    {
        new TableRepair('publication_galley_settings')->indexOfValues();
    }
};
