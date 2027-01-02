# Decisions: DOIs, payments, statistics, search, OAI-PMH

Numbers like D14 are findings of study 07 and 06.

## DOIs

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | "Never" creates no DOI by itself, but one for an issue (D14) | None at all, also not for issues | It says never | choice | `KeepDois`, `KeepDoisOfIssues`, `DoiSettings` |
| 2 | With "manual suffix" the DOI `prefix/` is created, the same for everything (D1) | None is created. Somebody has to type it | | fix | `SuffixGenerator` |
| 3 | A pattern can give a DOI with a missing part or a forbidden sign (D5, D6) | Refused, with the reason in the list "needs a DOI". Patterns are checked when saved | | fix | `SuffixGenerator`, `DoiSuffixPattern` |
| 4 | The journal is not told when a DOI could not be made while publishing | The same. The article is published and stands in the list "needs a DOI" | Publishing must not fail for it | choice | `DoiList` |
| 5 | Versions share a DOI unless the journal gives each its own | The same, also for galleys with the same label and language (U45 A10). Setting or removing it changes all versions that share it, also when it is assigned while a newer version is a draft (D16) | | choice | `DoiAssigner::attach()`, `SetDoi` |
| 6 | Bulk actions stop at the first error or skip silently (D13) | One answer for all: what was changed, and what was not with the reason | | fix | `BulkResult` |
| 7 | A DOI that could not be sent stays "submitted" (D19) | "Error", with the message of the agency | | fix | `DepositDoi::failed()` |
| 8 | Publishing a new major version leaves the DOIs of earlier versions as they are (D9) | They need to be sent again | Their metadata point to the new version | fix | `KeepDois` |
| 10 | The DOI of a deleted issue stays | They are deleted, unless something else uses them or an agency has them | Nothing leads to them any more | fix | `DoiUpkeep::deleteUnused()` |
| 98 | A DOI has to begin with the prefix of the journal (U45 A7) | Any prefix can be typed in, the form `10.number/suffix` is still required | Articles that come from another publisher keep their DOI | fix | `SetDoiRequest` |
| 99 | DOIs cannot be switched on without a prefix, but the message is lost (U45 A1) | They can. No DOI is generated, but one can be typed in | See 98 | choice, please review | `UpdateContextSettingsRequest` |
| 100 | The chosen agency is forgotten when its plugin is switched off (U45 Rule 34) | Nothing is sent, and the settings show "None". It is chosen again when the plugin is switched on | To switch a plugin off and on should lose nothing | choice | `RegistrationAgencies::chosen()` |
| 101 | Kinds of items that the new agency does not take stay ticked, or vanish without a word (U45 A6, A19) | The form says which ones it does not take, they are unticked when it is saved. DOIs that exist stay | | fix | `RegistrationAgencies::limitTypes()`, `DoiRegistrationSettings` |
| 102 | "Needs DOI" stays for ever when an earlier version has a public review without a DOI | "Assign" gives one to the public reviews of all versions that share a DOI | | fix | `DoiAssigner` |
| 103 | The help offers `%f`, the ID of a file, which never worked (U45) | Not offered. A pattern with it is refused | | fix | `doi.manager.settings.doiSuffixPattern` |
| 120 | The list of DOIs filtered by issue has the articles of which any version is in this issue | Those whose current version is in it, as in all other lists of submissions. An issue that does not exist is an error | One filter for all lists | choice | `IssueFilter`, `DoiList` |
| 460 | Only of a review that is not public the API says why it cannot get a DOI (422) | 409 `not_public` for everything that is there and that readers cannot see, such as a chapter without a page of its own | The manager needs the reason | fix | `DoiController::find()` |
| 512 | Changing or removing the DOI of an article is in its activity log only if each version has a DOI of its own, as on a server | Always, as "Submission metadata updated", which giving it one says, too | A DOI is cited. Who changed it should not depend on a setting | better | `SetDoi::record()` |
| 545 | Only a press and a server can limit "DOIs" to what is published or unpublished (`DoiListPanel` of each application) | A journal as well, beside "Workflow" | One list for all three. "Unpublished" shows what is accepted and waits for its issue | better | `doiStatuses.js` |
| 546 | The window with the DOIs of all versions stays open after "Save", with "Edit" again | It closes when everything is saved. If one DOI was refused it stays, with the reason at its field | As all windows with "Save" | choice | `DoiVersionsModal.vue` |

## Who can read

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 22 | An article without an issue cannot be open access (06 S11) | Its own access setting counts | | fix | `ReaderAccess` |

## Payments and subscriptions

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 32 | Open payments stay for ever (06 S4) | 30 days, removed a month later. A publication fee that an editor asked for does not end | | choice | `RequestPayment`, `OpenPayment::prunable()` |
| 33 | With manual payment nobody can record that an article was paid (06 S9) | Managers see open payments and confirm them | | fix | `POST openPayments/{id}/confirm` |
| 34 | Membership can be bought, which ends in an error (06 S6) | Removed. Memberships that exist still count | It never worked | choice | |
| 35 | Buying again stops a subscription that is active (06 S8) | Refused with `409`. It is renewed instead and goes on from its end | | fix | `BuySubscription`, `ExtendSubscription` |
| 38 | Reminders and the news about open access are sent twice or never (06 S16) | Once each, at most 7 days late, so that nothing is lost if the scheduler was off | | fix | `SendExpiryReminders`, `AnnounceOpenAccess` |
| 111 | Subscription managers, and managers who may not change settings, are offered "Institutions" and refused the page (U51 A16, U66 A1) | Both can manage institutions: a permission of its own, `manageInstitutions` | Subscriptions of institutions cannot be looked after without | fix, please review | `PermissionMatrix`, `InstitutionPolicy` |
| 112 | "Payments" is in the menu only if payments are on | Also in journals that require subscriptions, and the page opens in any case | Subscriptions are also sold by letter | choice, please review | `FeaturesOfJournals` |
| 113 | A subscription that waits for a decision can be bought once more | The reader goes on with the one that is there, unless it is expired or was never paid | | fix | `Subscription::isReplaceable()`, `BuySubscription` |
| 114 | An open request to pay stays when a manager activates or deletes the subscription | It is closed | Nobody should pay twice, or for nothing | fix | `ClosePaymentRequests` |
| 115 | Payments of subscriptions are told to the principal contact (U52 A8) | To the contact for subscriptions. Without one, to the principal contact | | fix | `Subscription::contactIn()` |
| 116 | A fee that is waived names the author as the one who decided | The editor | | fix | `RecordPublicationFee` |
| 117 | Payments can be on without a currency (U52 A5) | Refused | | fix | `UpdateContextSettingsRequest::checkCurrency()` |
| 118 | An article without an issue cannot be made open access in a journal with subscriptions (U51 A32) | A box in the form with the issue | | fix, please review | `publicationForms.js` |
| 119 | Journals have settings that nothing reads: names and descriptions of the fees, `membershipFee`, `submissionFee`, `purchaseArticleFeeEnabled`, `purchaseIssueFeeEnabled`, `delayedOpenAccessPolicy`, `defaultMetricType`, and `numPageLinks`, which the form for lists offers | The API and the form do not have them. What is stored stays in the database | A fee counts as soon as it is above 0. The new lists have no such row of page numbers | choice, please review | `JournalDefinition` |
| 487 | Six months after 31 December is 1 July, after 31 August 3 March: a day that the month does not have runs over into the next one | The last day of the month: 30 June, 28 February. For the date of open access and for the end of a subscription | "Six months" ends in the sixth month | choice, please review | `PublishIssue::access()`, `ExtendSubscription` |

## Statistics

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 51 | One broken log stops all others (S3) | Each is a job of its own, stays where it is and is tried again the next day. Reading a log again replaces its numbers | | fix | `ProcessUsageLog`, `UsageCounter` |
| 52 | Old months can be compiled again only with a flag | The same: `{application}:usage:process --month= --force`. It warns about days without a log | | | `ProcessUsage` |
| 53 | "Unique" is a sliding hour in MySQL and an hour of the clock in PostgreSQL (S10) | An hour of the clock | As COUNTER says | fix | `UsageCounter` |
| 55 | Word files are in no column (S6) | Under "other" | | fix | `UsageFileType` |
| 56 | Filters by section and issue look at any version (S24) | At the current one | | choice | `PublicationStatistics` |
| 57 | Section editors see lists but no single article (S2) | The figures of published articles are for everybody with `viewStatistics` | | choice | `can:viewStatistics` |
| 59 | The list has only articles that were read | The same | All others have the number 0, and an article without readers is not a line of a log | choice | `PublicationStatistics` |
| 60 | A rate or a time without any data is 0 or -1 | `null` | 0 would be an answer | fix | `EditorialStatistics` |
| 61 | The last day is left out of some figures (E1), averages of less than a year are nonsense (E2) | Included; no average | | fix | `EditorialStatistics` |
| 62 | Regions have names | Only codes (`CA-BC`) | The names need a list that we do not ship | choice | `PlaceViewsResource` |
| 63 | COUNTER calls everything open access (S18) | `Controlled` for articles that need a subscription | | choice | `ReportsOfJournals` |
| 64 | IR_A1 has investigations (S17), several COUNTER reports lose rows (S11-S16) | Corrected | | fix | `ReportsOfJournals` |
| 65 | Reports of COUNTER 4.1 (S26) | Gone | Replaced in 2019 | choice | |
| 108 | A year or an article that makes no sense is a remark in the COUNTER file | The form refuses it. Programs that ask for JSON get their report with the warning of the standard | Nobody looks for it above the numbers | fix | `CounterController::validateForPeople()` |
| 109 | A submission that was rejected at once, taken back, and declined after the review counts as both | Only the last decision to decline counts, so the two rows add up | | fix | `EditorialStatistics::datesDecided()` |
| 110 | Names of regions come from a library | From a list of ISO 3166-2, in English | Symfony has only countries. The file has 100 kB and comes from the Debian package iso-codes (LGPL 2.1), which the old application had, too | choice, please review the licence | `RegionNames`, `resources/data/regions.json` |
| 120 | A double click is two views of the same address within 30 seconds, so two versions of an article opened one after the other are two views | Two views of the same thing: the page of an article is one thing, whatever version or address. Exactly 30 seconds are two views, as before | The numbers are those of the article, and the same page has several addresses | choice | `UsageCounter` |
| 121 | The files of the statistics have titles without the subtitle, the page has them with it | With the subtitle. Reports of COUNTER are without it, as in 3.6, so that a library finds the row of last year | A file says what the page says | choice | `PublicationStatisticsController`, `WorkInReport` |
| 122 | The numbers of people by role have a row for every role | Only for roles that the journal has a group for | A preprint server has no reviewers, a press no managers of subscriptions | choice | `UserStatistics` |
| 123 | Years of publication as a range (`yop=2020-2023`) end a COUNTER report with an error in PostgreSQL. Its table names only the last author of an article, and an author without an ORCID gets the one of the author before | They work, all authors, only the own ORCID | | fix | `ReportRequest::allowsYear()`, `Counter\Report` |
| 190 | The table of the COUNTER report TR takes `item_id` for the id of an article and refuses that of the journal. The same report in JSON takes it for that of the journal | In both it is the journal | That is the title of the report. The form does not ask for it, only programs send it | fix | `ReportType::$isOfContext` |

## Search

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 71 | MySQL finds any of the words, PostgreSQL all | All, on both. `"a phrase"` and `-without` work, too. "or" is a word like the others, as before | | fix | `DatabaseEngine`, `BooleanQuery` |
| 72 | Newest first | The best match first: names and titles count more than the text. Newest first without a text | | choice | `DatabaseEngine::relevance()` |
| 73 | A search needs a text (06 E28) | Filters are enough | | fix | |
| 74 | English word forms in PostgreSQL, whatever the language | The same | The indexes are built like this. Whole words are found in every language | choice | |
| 76 | Texts are cut at 64 KB in MySQL | At 500 KB | More does not fit into the index of PostgreSQL | choice | `TextExtraction::MAX_BYTES` |
| 96 | "sea-level" excludes articles with "level" on MySQL, and finds nothing on PostgreSQL if the text has "sea level" | A hyphen inside a word is part of it. On PostgreSQL the parts are found too |  | fix | `BooleanQuery`, `DatabaseEngine` |
| 97 | Keywords and subjects are not searched by the box (U15 A23) | They are | Editors enter them for this | fix | `DocumentBuilder` |

## OAI-PMH

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 81 | Journals that publish somewhere else are harvested without addresses, but MARC has them (U19 A9) | Without addresses in every format | The records have DOIs, and indexes want them, too | fix | `WorkMetadata::address()` |
| 82 | Pages are counted, so records are missed when something changes in between (O5) | They go on after the last id | | fix | `OaiRecords::page()` |
| 83 | "Peer-reviewed" for every article, in the language of the interface (O6) | If the section is reviewed, in the language of the article | | choice | `ArticleFacts::types()` |
| 84 | Always `publishedVersion` (O7) | `submittedVersion` for "Author's Original" and for a manuscript under review | | choice | `DublinCore` |
| 85 | Both MARC formats break their schema (O2) | One mapping for both, in fields that the schemas allow. The language in field 008 is the one of the article | | fix | `MarcRecord` |
| 86 | Abstracts with HTML | Plain text | | fix | `WorkMetadata::plain()` |
| 87 | The record of an earlier version leads to the current one (O12) | To that version | | fix | `WorkMetadata::address()` |
| 88 | An article without JATS stops the whole list (O3) | It is left out of lists in such a format | | fix | `OaiFormat::supports()` |
| 89 | February 30 is a date (O10), a repeated argument is ignored | `badArgument` | | fix | `OaiRequest` |
| 90 | Two sections with the same abbreviation: one of them is missing (O11) | Both are in the set | | fix | `OaiSets::limit()` |
| 91 | The set `driver` comes from a plugin | It is part of the application, for all journals: articles with a file that everybody can read, also of issues that are open by now. A plugin can still add formats, not sets | OpenAIRE harvests it, and it costs one condition | choice | `DriverSet` |
| 130 | A title in French gets the subtitle in English if it has none of its own | The French title alone | Half of it is not in the language that the record names | fix | `WorkMetadata::titles()` |
| 131 | The supporting agencies are missing in Dublin Core, because the field has another name by now | They are `dc:contributor`, as before | | fix | `DublinCore` |
| 132 | The address of the licence is said to be in the language of the article | An address has no language | | fix | `DublinCore` |
| 104 | One section has a set for each language of the request (U19 A21), names are in that language | One name, in the primary language, whatever address is asked | A harvester that knows a set must find it again | fix, please review | `OaiSets` |
| 105 | MARC 245 has the title without its subtitle | `$a` as before, the subtitle in `$b` | | fix | `MarcRecord::title()` |
| 106 | On the last page for browsers there are "more results", and the formats of a record are those of the archive (U19 A4, A5) | Neither | | fix | `public/oai2.xsl` |
