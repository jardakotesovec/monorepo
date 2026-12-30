<?php

/* Plugins of version 3 whose work the application does itself. Those that are plugins again are found by their name. */

return [

    // By their name in plugin_settings
    'replaced' => [
        'acronplugin', 'browseblockplugin', 'developedbyblockplugin', 'languagetoggleblockplugin',
        'creditplugin', 'customblockmanagerplugin', 'fundingplugin', 'googlescholarplugin', 'orcidprofileplugin', 'staticpagesplugin', 'tinymceplugin', 'usageeventplugin',
        // It came with the plugin of its agency.
        'crossrefexportplugin',
    ],

    // Kinds that had no switch, by the name of the directory
    'built_in' => [
        'plugins.importexport' => ['native'],
        'plugins.metadata' => ['dc11'],
        'plugins.oaiMetadataFormats' => ['dc'],
    ],

];
