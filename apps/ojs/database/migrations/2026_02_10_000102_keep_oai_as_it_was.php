<?php

use Illuminate\Database\Migrations\Migration;
use Pkp\Core\Upgrade\OldContexts;

return new class extends Migration
{
    public function up(): void
    {
        OldContexts::keepSettings(['enableOai' => '0']);
    }
};
