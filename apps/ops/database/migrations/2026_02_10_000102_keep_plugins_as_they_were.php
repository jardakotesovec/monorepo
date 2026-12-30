<?php

use Illuminate\Database\Migrations\Migration;
use Pkp\Core\Upgrade\OldContexts;

/** Plugins that are on today where nobody has decided, also as long as this application does not have them yet. */
return new class extends Migration
{
    public function up(): void
    {
        OldContexts::keepPluginsOff(['announcementfeedplugin', 'citationstylelanguageplugin', 'pdfjsviewerplugin', 'webfeedplugin']);
        OldContexts::keepSettings(['enableOai' => '0']);
    }
};
