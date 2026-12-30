<?php

/* Plugins of version 3 whose work the application does itself. Those that are plugins again are found by their name. */

return [

    // By their name in plugin_settings
    'replaced' => [
        'acronplugin', 'browseblockplugin', 'developedbyblockplugin', 'informationblockplugin', 'languagetoggleblockplugin', 'makesubmissionblockplugin',
        'creditplugin', 'customblockmanagerplugin', 'dublincoremetaplugin', 'fundingplugin', 'googlescholarplugin', 'htmlmonographfileplugin',
        'orcidprofileplugin', 'staticpagesplugin', 'tinymceplugin', 'usageeventplugin', 'manualpayment',
    ],

    // Kinds that had no switch, by the name of the directory
    'built_in' => [
        'plugins.importexport' => ['csv', 'native', 'onix30', 'users'],
        'plugins.metadata' => ['dc11'],
        'plugins.oaiMetadataFormats' => ['dc'],
        'plugins.paymethod' => ['manual', 'paypal'],
        'plugins.reports' => ['monographReport', 'reviewReport'],
    ],

];
