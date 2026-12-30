<?php

/*
| What an upgraded database has and nobody reads, with the reason. UpgradedDatabase finds everything else. Tables that only
| an old database has are in CompareSchema::LEFT_BEHIND.
|
| The names of settings are those of version 3. "*" is the table of the journal, press or server.
*/

return [
    'tables' => [
        'filter_groups' => 'Version 3 kept its converters of XML and citations in the database. Here they are classes. New databases have the tables too, so that both are the same.',
        'filter_settings' => 'See filter_groups.',
        'filters' => 'See filter_groups.',
        'navigation_menu_item_assignment_settings' => 'A copy of the title that the item had when it came into the menu. Readers see that of the item.',
    ],

    'settings' => [
        'author_settings' => [
            'affiliation' => '3.5 has copied it into author_affiliation_settings.',
            'orcidSandbox' => 'Nothing in version 3 writes it.',
            'rorId' => 'Of the ROR plugin. 3.5 has copied it into author_affiliations.',
        ],
        'event_log_settings' => [
            'name' => 'Until 3.2 the title of a file that somebody has sent. Its name is in filename.',
            'revisedFileId' => 'The number that a file had until 3.2.',
        ],
        'publication_settings' => [
            'accessStatus' => 'It has been a column since 3.3, and for preprints it says nothing.',
            'categoryIds' => 'A second copy of publication_categories, written by mistake.',
            'cleanTitle' => 'Titles without signs, for sorting in 3.1.',
            'hide_author' => '3.2 has copied the choice of 3.1 under this name, which no version has read.',
            'language' => 'Authors wrote it down in 3.1. Since 3.2 the language of each galley is what OAI says.',
            'seq' => 'It has been a column since 3.3, and for preprints it says nothing.',
        ],
        'site_settings' => [
            'showDescription' => 'Of 3.1. Themes decide about the list of journals.',
            'showThumbnail' => 'Of 3.1. Themes decide about the list of journals.',
            'showTitle' => 'Of 3.1. Themes decide about the list of journals.',
            'taskRunnerLastRunSummary' => 'What the tasks of 3.5 did last. Here scheduled_tasks says it.',
        ],
        'submission_settings' => [
            'workType' => 'Of OMP 3.2.0. The upgrade has copied it into a column.',
        ],
        '*' => [
            'defaultMetricType' => 'There is one kind of usage since 3.4.',
            'delayedOpenAccessPolicy' => 'No page of 3.3 or later shows it.',
            'enableAuthorScreening' => 'Of OPS, where nothing reads it.',
            'enableClockss' => 'In presses and servers. Only OJS has the pages for it.',
            'enableLockss' => 'In presses and servers. Only OJS has the pages for it.',
            'numPageLinks' => 'Lists show as many pages as there is space for.',
            'rateReviewerOnQuality' => 'Editors can always rate a review.',
            'useDefaultDoiSuffix' => '3.4 has made doiSuffixType of it.',

            // Of versions before 3.2. The tools for readers (rt) were a window beside an article.
            'authorSelfArchivePolicy' => '3.2 and later have it on no page and in no form.',
            'copyeditInstructions' => 'Of a step that version 3 does not have.',
            'metaCitations' => 'The setting is citations since 3.2.',
            'proofInstructions' => 'Of a step that version 3 does not have.',
            'refLinkInstructions' => 'Of a step that version 3 does not have.',
            ...array_fill_keys(array_map(
                fn (string $tool) => "rt$tool",
                ['Abstract', 'AddComment', 'CaptureCite', 'DefineTerms', 'EmailAuthor', 'EmailOthers', 'PrinterFriendly', 'SupplementaryFiles', 'ViewMetadata'],
            ), 'There are no such tools.'),

            // Fees that version 3 keeps and takes from nobody, see decisions/business.md.
            'membershipFee' => 'There are no memberships.',
            'membershipFeeDescription' => 'There are no memberships.',
            'membershipFeeName' => 'There are no memberships.',
            'publicationFeeDescription' => 'The fee has one name in all journals.',
            'publicationFeeName' => 'The fee has one name in all journals.',
            'purchaseArticleFeeDescription' => 'The fee has one name in all journals.',
            'purchaseArticleFeeEnabled' => 'A fee counts as soon as it is above 0.',
            'purchaseArticleFeeName' => 'The fee has one name in all journals.',
            'purchaseIssueFeeDescription' => 'The fee has one name in all journals.',
            'purchaseIssueFeeEnabled' => 'A fee counts as soon as it is above 0.',
            'purchaseIssueFeeName' => 'The fee has one name in all journals.',
            'submissionFee' => 'Nobody pays for sending a submission since 3.0.',
        ],
    ],

    // By their name in plugin_settings. "*" is any of them.
    'plugins' => [
        '*' => [
            'context' => 'The place of a block. Since 3.2 the list of blocks, sidebar, says it.',
            'seq' => 'See context.',
        ],
        'acronplugin' => ['crontab' => 'The tasks of the application are in its code.'],
        'announcementfeedplugin' => ['dateUpdated' => 'The feed takes the day of the newest announcement.'],
        'browseblockplugin' => array_fill_keys(['browseCategories', 'browseNewReleases', 'browseSeries'], 'The upgrade has copied it into browseLists of the press.'),
        'customblockmanagerplugin' => ['blocks' => 'Read, see CustomBlocks. The blocks themselves stand here under names of their own.'],
        'driverplugin' => ['driver' => 'The set belongs to every journal, see business 91.'],
        'manualpayment' => ['manualInstructions' => 'The upgrade has copied it into the settings of the journal or press.'],
        'webfeedplugin' => ['displayItems' => 'Read in journals. A press or server has no issue that its feed could show.'],
        'paypalpayment' => ['accountName' => 'PayPal does not ask for it, see site 8.'],
    ],
];
