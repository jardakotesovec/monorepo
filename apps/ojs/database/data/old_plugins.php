<?php

/* Plugins of version 3 whose work the application does itself. Those that are plugins again are found by their name. */

return [

    // By their name in plugin_settings
    'replaced' => [
        'acronplugin', 'browseblockplugin', 'developedbyblockplugin', 'informationblockplugin', 'languagetoggleblockplugin', 'makesubmissionblockplugin', 'subscriptionblockplugin',
        'creditplugin', 'customblockmanagerplugin', 'driverplugin', 'dublincoremetaplugin', 'fundingplugin', 'googlescholarplugin', 'htmlarticlegalleyplugin',
        'jatstemplateplugin', 'orcidprofileplugin', 'staticpagesplugin', 'tinymceplugin', 'usageeventplugin', 'manualpayment',
        // Each came with a plugin of its agency.
        'crossrefexportplugin', 'dataciteexportplugin', 'doajexportplugin',
    ],

    // Kinds that had no switch, by the name of the directory
    'built_in' => [
        'plugins.importexport' => ['native', 'pubmed', 'users'],
        'plugins.metadata' => ['dc11'],
        'plugins.oaiMetadataFormats' => ['dc', 'marc', 'marcxml', 'oaiJats'],
        'plugins.paymethod' => ['manual', 'paypal'],
        'plugins.reports' => ['articles', 'counter', 'counterReport', 'reviewReport', 'subscriptions'],
    ],

];
