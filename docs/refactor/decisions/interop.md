# Decisions: agencies, import and export

Numbers like I14 are findings of study 07, numbers like U63-A8 of the specs.

## Import and export

### Runs of a tool

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| X3 | Two imports at the same time can create the same section twice | One import per journal at a time, the next one waits | | fix | `Runner` |
| X4 | Some errors stop the import, some only remove a part, some are reported after a good import (I12) | An error means that nothing came in, a warning that something was left out or changed. All errors of the file are listed with the article and nothing stops at the first one | | fix | `Report`, `Runner` |
| X6 | The list to choose from can be narrowed by the stage of a submission | Only by the stages that the application has: a journal is not asked for an internal review | | fix | `SubmissionChoices` |

### Native XML

The format is that of 3.6, without changes, and files of 3.3 to 3.5 can be read. The same code writes and reads preprints. What is
different there is in [the decisions of OPS](../../shared-core/decisions/ops.md), from 250.

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| X10 | The file is checked against the schema of 3.6, so older files are refused | It is not checked as a whole. What cannot be used is reported in words. An element that the format does not have, wherever it is, is left out with a warning that names it and the article | Files of 3.3 to 3.6 can be read, and messages of a schema tell managers nothing. One element that a plugin or another program has added does not keep a whole issue away | choice | `ImportFile`, `Session::reportUnknown()` |
| X11 | Codes of languages from 3.3 ("en_US") and 3.4 are taken as they are | They get their present names, unless the journal uses the old code itself | Otherwise the texts are in a language that nobody can edit | fix | `Languages::renamed()` |
| X12 | Contributor roles are numbers, which another installation has for other roles | The same, but the export adds a note (a processing instruction, which other programs ignore) with the meaning of the numbers. A role of the same meaning is taken. A file without the note and with an unknown number gives an author, with a warning | | fix, please review: a file of 3.6 from another installation can still give a wrong role if the number exists here too | `Contributors::roleOf()` |
| X14 | No matching issue: an error, and an unpublished issue is created all the same. Several: the first (I3) | None: created without publishing it, with a warning. Several: an error | | choice | `Issues` |
| X15 | An issue that is there already is not changed, the articles are added | The same | | choice | `Issues` |
| X16 | Sections: a title is never compared (I7), "0" is no abbreviation (I9), and the export writes the abbreviation in the language of the interface (I8) | By abbreviation, else by title. The export writes the main language of the journal, and the title if there is no abbreviation. New sections come only with an issue | | fix | `Sections` |
| X17 | The title gets its prefix twice (I10) | Export without the prefix. An import removes it from titles of older files | | fix | `PublicationWriter`, `Publications` |
| X18 | Published articles come in at the stage Production (I11) | Done, if the current version is a published version of record | | fix | `Articles` |
| X19 | Without a date of publication the version has none | That of the issue, or today, with a warning | Published things need a date | choice | `Publications` |
| X20 | An unknown genre drops the file (I14) | The first genre of the journal, with a warning | A file is worth more than its type | choice | `SubmissionFiles` |
| X21 | Numbers of source files are copied (I14) | They are mapped to the new files at the end | | fix | `SubmissionFiles` |
| X22 | Files of reviews, discussions and decisions are left out with an error | The same, with a warning. The format has no place for reviews and discussions | The format has no place for reviews and discussions. A whole submission with its reviews would need a new one | choice | `FileWriter` |
| X23 | Address in use (`url_path`): an error of the database | Left out with a warning | | fix | `Import\Identifiers` |
| X25 | Options of the command: no embedding, or addresses | `--option=embed=0` writes the paths of the files. `use-file-urls` is gone | The addresses needed a sign-in | choice | `WritesFile` |
| X27 | A contributor without a given name stops the import | One name is enough. It is copied to the language of the submission if it is missing there | | choice | `Contributors` |
| X28 | Imported articles notify nobody | The same. They are put into the search index, and their log has "imported" | | choice | `SubmissionImported` |
| X29 | A person without an email address or a country, or an organisation without a country, comes in with a message | The same, as a warning. Nothing is said about people without a role or articles in no issue in files that this version wrote (U63 A8) | The form for contributors asks for both, so somebody has to add them | fix | `Contributors::reportWhatIsMissing()` |
| X30 | An import loses the consent of the author to a galley (`approved`) and the supporting agencies, although the file has them | They come in | | fix | `Representations`, `Publications` |
| X31 | An organisation is written by its name alone if this installation has not loaded the list of ROR, or not this entry | With its ROR ID and the names that are known here | | fix | `PublicationWriter` |
| X32 | 3.6 writes the revisions of a file from the newest to the oldest and reads them as they come, so that they change their order | They come in by their numbers, the oldest first | | fix | `SubmissionFiles` |
| X33 | A draft gets 1 January 1970 as the date on which it was submitted | It has none, also when it comes from 3.6 | | fix | `Submissions` |
| 504 | The warning about a file that is not in the export has its number only | Its name too | Nobody knows files by their numbers | better | `packages/plugins/native` |

### Users XML

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| X42 | A problem with one user can stop the file (I17) | Each user is a transaction. What was not possible is listed, the others come in | | fix | `ImportUsers` |
| X45 | A command sends the mail too | Without `--user=` it does not, as there is no sender. People can use "forgot password" | | choice | `CreateAccount` |
| X46 | A role that the journal does not have: created if it is described in the file, whether somebody has it or not, else skipped without a word | Created when somebody gets it. Otherwise one warning for each name | A journal in another language would get a second set of roles | choice | `Import\Roles` |
| X49 | Role dates in any usual way; the same role again is no message, an overlapping time is one | The same | | choice | `Moment`, `Roles` |
| X50 | Of an affiliation in several languages only the first is read | All | | fix | `Accounts` |

## Agencies

### Crossref

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R1 | Without an answer the DOI stays "submitted" for ever (D19) | Asked again until there is an answer. What is refused, or not answered for days, is an error with its reason | | fix | `CheckDeposit`, `CrossrefAgency` |
| R2 | A DOI that several versions share is sent twice with versioning on (A8) | Once, with the newest version | | fix | `packages/plugins/crossref` |
| R3 | Versioning or Crossmark without the DOI of the update policy gives invalid XML (A9) | It has to be entered when one of them is switched on. While it is empty, e.g. from 3.6, Crossmark is left out of the XML | | fix | `CrossrefPlugin::checkSettings()` |
| R4 | A review can be sent although its article has no DOI | Refused, with that reason | Crossref cannot connect it | fix | `CrossrefAgency` |
| R6 | The Crossmark button is in the template of the article | A block of the article page that managers place in the options of the theme | Themes decide where things are | choice, please review: after the upgrade it has to be chosen | `crossmark` block |
| R7 | The number of a round of reviews counts from 0 in the XML, from 1 in the title (A10) | The same | Reviews that are registered would change | choice | `ReviewXml` |

### DataCite

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R20 | The test system never stores a result (A2) | It does, and says that the DOI itself is not registered yet | | fix | `DataciteAgency` |
| R21 | All versions are marked, only the current one is sent (A3) | One record per DOI, with `IsNewVersionOf` to the earlier version | | fix | `plugins/datacite` |
| R22 | "Accepted" is the first acceptance, the comment says the last (A4) | The first, as for PubMed | | choice | `Record` |
| R23 | A supplementary file with a subject breaks the deposit (A6). Export needs `tar` (A5) | Works. One file: XML, several: ZIP | | fix | `Record`, `ExportFile` |

### DOAJ

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R40 | An article that failed is never tried again (A13) | With automatic registration every day, five times at most | | choice | `Synchronize` |
| R41 | An article that is taken offline stays at DOAJ | Its record there is deleted | DOAJ would lead readers to nothing | choice, please review | `WithdrawArticle` |
| R42 | The id of a deleted record is only forgotten in memory (A12) | Stored at once | | fix | `WithdrawArticle` |
| R43 | "Register" checks nothing | Title and ISSN are checked before anything is sent, with the reason in the list | | fix | `Record::problems()` |
| R44 | Changing the metadata of a registered article changes nothing | It says "Needs Sync", and is sent with the next daily run if registration is automatic | | fix | `FollowVersions` |
| R45 | The file is checked as a whole, and an error does not say which article it is about | Each article is checked by itself and named. The check can be switched off, then problems are only warnings | | fix | `ExportArticles` |
| R46 | The list of articles is a tab of the import and export tool | A page of its own, "Content > DOAJ". The export is a tool like the others | | choice | `DoajArticles.vue` |
| R48 | The list can be filtered by issue, and a title opens the article | The same | They were missing at first | fix | `DoajArticles.vue` |
| R47 | Settings in two places, `doajplugin` and `doajexportplugin` | One, `doajplugin`. A migration moves the key | | choice | its migration |
| 502 | Without an API key the list offers no "Register". "Mark registered" without a selection says "No objects selected." | Both buttons are always there. They are off as long as they cannot be used, and the text above the list says what is missing | The same as in the other lists | choice | `DoajArticles.vue` |

### PubMed

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R60 | HTML in titles and references goes into the file as text | As the elements of PubMed (`i`, `b`, `sup`, `sub`, `u`) | | fix | `ArticleXml` |
| R61 | Organisations are written as a person | `CollectiveName` | | fix | `ArticleXml` |
| R62 | An error in one article is an error without a name | Every article is checked against the DTD, and named | | fix | `WritesArticles` |

### URN and other identifiers

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R80 | Each plugin for identifiers changes forms, schemas and templates | A contract. The core keeps the values unique, and has the API, the reader pages and the native XML for all of them | | choice | `PublicIdentifier` |
| R81 | The script in the browser computes the check number, and a sign outside of its table gives nonsense (U3) | On the server. Without a number for a sign there is a message | | fix | `CheckDigit` |
| R82 | Uniqueness only of typed suffixes, within one kind (U4) | Of the whole URN in the journal, whatever kind it is, without regard to capital letters. Versions of an article may share theirs | | fix | `PublicIdentifiers::isFree()` |
| R83 | A suffix can be stored without a URN | Only the URN is stored. A suffix from 3.6 is offered when the URN is assigned | One value cannot disagree with another | choice | `urn_suffix` |
| R84 | "Namespace" is a setting that only fills in the prefix | Gone, the prefix says it | Nothing read it | choice | `UrnPlugin::settings()` |
| R85 | `%f` is offered in patterns, although files get no URN | Refused | It could never be filled | fix | `SuffixPattern` |
| R86 | The window that publishes an issue offers its URN with a ticked box. Articles get theirs by hand, and the window before publishing says what has none | The same | The new application gave issues one in any case, also with the box not ticked | fix | `publishIssueForm`, `PublishingResource` |
| R87 | A pattern without a value for a symbol | A message that names the symbol, or says that the article is in no issue | | fix | `Pattern` |
| R88 | Fields in the forms of articles, galleys and issues | The core has a page "Identifiers" for each version with its galleys, and a tab in the panel of an issue, for every plugin with a `PublicIdentifier`. "Reassign URNs" is in the menu of the plugin, "Clear Issue Objects URNs" in the menu of an issue | A plugin for another identifier needs no script | choice | `ItemIdentifiers`, `plugins/urn/resources` |
| R89 | Publisher IDs of articles may be used twice, those of others may not be a number or have a "/", and cannot be taken away (U44 A2, A3, A5) | Each is unique among the things of its kind, for articles too; versions share theirs. Everything else is allowed, as it is in no address | | fix, please review | `UnusedPublisherId` |
| R90 | The JATS XML has the number of the article as publisher ID, whatever was typed (U44 OJS2) | The one that was typed, else the number | | fix | `Jats\Front` |

## Reports and small plugins

### Reports

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R100 | A report is a plugin with a page of its own | A contract with options and lines. The columns of the bundled ones have their old names and order | One form and one download for all | choice | `Report` |
| R103 | Only editors who are assigned now are in the report of articles, and some decisions have no name | Also those who decided and are not assigned any more. All decisions have their names | | fix | `PeopleInColumns::editors()` |
| R104 | Titles have markup and entities | Plain text, as for the abstract | | fix | `ArticlesReport`, `ReviewsReport` |
| R106 | A request that was cancelled has days overdue, and one without a date is overdue since 1970 | Only what is still open and has a date | | fix | `ReviewsReport` |
| R107 | Always all of the journal, collected in memory | The same, or from and until a day: date of submission for articles, date of the request for reviews. The file is sent while it is read | | choice | `DateRange` |
| R108 | COUNTER as a file for "The World" | Also for one institution | The numbers are there | choice | `CounterReport` |
| R109 | The agencies of an article are always empty. The comments of a reviewer are in the line of every round. An institution whose contact has no country ends the report of subscriptions | Each is right | | fix | the three reports |
| R220 | A feed names the copyright of a work that has no holder: "Copyright (c) 2026" | The line is left out | It says nothing | fix | `WorkFeed` |
| R222 | `<docs>` in RSS 2.0 leads to an address at Harvard that has moved | To rssboard.org, where the description is | | fix | `Rss2Writer` |
| R223 | Keywords that were added later with the same place are in any order | In the order of the editors, and of their numbers where that is the same | | fix | `TermRow` |
| R224 | The report of articles names a decision in words of its own | As the workflow does | One name for one thing | choice | `ArticlesReport` |
| R225 | The report of reviews has the title without the subtitle | The whole title, as in the other reports | | choice | `ReviewsReport` |
| R226 | The report of articles writes countries in the long form of ISO: "Iran, Islamic Republic of" | As the forms do: "Iran" | One name for one thing | choice | `ArticlesReport` |
| R227 | The date, `published` and the attributes of feeds, the column "Updated" and the order of the roles in the report of users | The same again. "Updated" is empty, as in 3.6 for everybody who did not change their profile | Programs read these files | same | `packages/core/src/Feeds`, `UserReport` |

### Publication Facts Label

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R120 | A web component with a font of 1 MB. Nothing without a script | HTML with the font of the theme | | choice | `label.blade.php` |
| R123 | An article with two authors who declare competing interests, or with two funders, counts twice. The start date is compared as a number, and ignored for competing interests | Each article counts once, from the start date on | | fix | `JournalFacts` |
| R124 | Drafts that were never submitted lower the rate of acceptance. Reviewers who declined raise the average number of reviewers | Neither counts | The numbers that PKP gets change a little | choice, please review | `JournalFacts` |
| R125 | An article without a date of submission has a number of days until today | "N/A" | | fix | `Label` |
| R126 | "Yes" for funding and data availability is a link to a part of the page that is not there in every theme | Without a link. The competing interests are on the page and linked | | choice | `Label` |

### Upgrade

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| R130 | "Recommend articles" is switched on for the whole site | For each journal. The upgrade switches it on or off in all of them as it was | | choice | `keep_plugins_as_they_were` |
| R131 | Feeds, citation styles, the PDF viewer and DOAJ are off until somebody switches them on | On in new journals. In a journal from 3.6 they stay off if nobody had switched them on | | choice | `keep_plugins_as_they_were` |
| R132 | A plugin that does not work any more is silently gone | `ojs:upgrade` names it with the journals that used it, each time it runs. Its settings are kept | | choice | `OldPlugins` |

## ORCID, ROR, references, JATS and the text of articles

### ORCID

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O3 | Settings of the site and of the journal | The same: those of the site win. On a test installation (`ojs.sandbox`) ORCID is never asked | | choice | `OrcidSettings` |
| O5 | The entry of an article is sent when a version is published | The same, with the version that is current. Changes of its metadata go out too, after five minutes | One article, one entry | choice | `DepositOrcidWork`, `KeepOrcidRecords` |
| O6 | An entry that the person deleted is made again with the next publication | Not until an editor asks for it | It is their record | choice | `DepositOrcidWork` |
| O7 | A person who has not given enough rights is asked by email at every attempt to send something | Once a month at most, and never after "no". An editor can always ask | | choice | `AskForOrcidAccess` |
| O8 | Removing an iD gives the permission back at ORCID | The same, unless another account or contributor still uses it | Others would lose it without knowing | choice | `RevokeOrcidAccess` |
| O13 | Saving the settings of a journal that the site has connected switches the journal's own ORCID on (U04 A17) | The box is shown ticked and locked, and never sent. The API refuses it | | fix | `accessForms.js` |

### ROR

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O20 | A scheduled task unpacks the file and imports it | The queue does it once a month, reading out of the archive. `ojs:ror:update` starts it, or takes a file for servers that cannot reach Zenodo. Errors are among the failed jobs | | choice | `UpdateRorOrganizations`, `RorDump` |

### References

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O30 | The answers of the services can replace what somebody filled in (U42 A25, A26) | They only fill what is empty. "Reprocess" starts from the text, and then changes by hand are gone, as the question says | | fix | `LookUpReference`, `LookUpReferences` |
| O31 | A chain of jobs, one for each service | One job that goes on where it was interrupted. Being told to wait is no failure | | choice | `LookUpReference` |
| O32 | An iD that ORCID does not know is removed from the reference | The same | | choice | `OrcidNames` |

### JATS

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O40 | A plugin makes the document, and without it there is none | Part of the application. Plugins change it with `JatsComposing`, `oai-jats` uses the same parts | | choice | `app/Jats` |
| O41 | The text comes from the current version, as one paragraph with tags in it (U48 A6, A7) | From this version. A galley in JATS gives its body as it is, HTML becomes sections, lists, tables and pictures, other files plain text | | fix | `ArticleBody`, `HtmlContent` |
| O42 | Readers get a copy that is up to a day old (U48 A8) | Always as it is now. Only the text of PDF files is remembered, by file | | fix | `JatsArticle` |
| O44 | "12–19" gives no pages (U48 A29) | It does | | fix | `Publication::pageRange()` |
| O46 | Present name of the journal, former names in `custom-meta` | The name at the time of publication | As in citations and OAI-PMH | choice | `Front` |
| O49 | JATS 1.2, Journal Publishing | The same. The tests check it against the DTD in `resources/dtd/jats/1.2`. A journal without an ISSN is not valid, as the DTD wants one | | choice | `JatsArticle` |

### The text in the editor ("Body Text")

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O60 | Saving and exporting at the same time can make two galleys (U48 A23) | One after the other | | fix | `SaveEditorGalley` |
| O61 | Every save adds to the history of the file | Only the last text is kept | | choice | `SaveBodyText` |
| O62 | A PDF is the body of the request | It is uploaded like any other file | | choice | `BodyTextController` |
| O63 | The editor offers the citation styles of the plugin, IEEE without it | The same. The plugin answers the event `ListingCitationStyles`, and the editor leaves out what it cannot write. A style that the journal gave up stays in the texts that have it | | | `BodyTextController`, `citationStyles.js` |
| O72 | "Cite" does nothing at the end of a paragraph that ends in a citation (U48 A28), and what is typed behind a citation is lost | Cursor and text go behind the citation | | fix | `useCitationStyle.js` |
| O73 | "Create PDF" adds a second galley "PDF" beside one that somebody uploaded (U48 A25) | It asks before. The one of the editor is replaced as before | | fix | `useBodyTextExport.js` |
| O74 | A text that is too large is not saved, and nobody says why (U48 A26) | The answer names the limit of the server | | fix | `ProblemDetails` |

### Reviews as files

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| O71 | The XML names the DTD for archiving | That for publishing, like the JATS of an article. The tests check it | | choice | `ReviewExport` |

## Plugin platform

What an outside developer missed who wrote `packages/plugins/tests/funding` from [plugins.md](../plugins.md).

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| P1 | The examples for developers are plugins in repositories of their own | One example in the tests. The tests install it, so it cannot become outdated, and no installation has it. It works in OJS, OMP and OPS | | choice | `packages/plugins/tests/funding` |
| P2 | A plugin changes a form by a hook in PHP | `extendForm()` and `addPublicationTab()` in the script. An extension of a form works from its first moment on, not only after it is made again | Each plugin would have written the same lines | fix | `registry.js`, `builtFormStore.js` |
| P3 | A plugin installs the texts of its emails in all languages | They are messages of the plugin until somebody changes them | Nothing to install, update or remove | choice | `MailType`, `EmailTexts` |
| P4 | Each plugin has a configuration and packages for its build | `npm run build:plugin plugins/{name}` | The files were the same | choice | `buildPlugin.mjs` |
| P5 | The title of a plugin in `plugin.json` is a text or a key | A key in all bundled plugins but Eidos, with the translations there were. The list is in the order of the translated titles | It was in English for everybody, and in the order of the keys | fix | `PluginController` |
| P6 | Reports load the permissions of their submissions themselves | `EditorialSubmissions::lazily()` does | Two had the same loop | choice | `ArticlesReport`, `ReviewsReport` |
| P7 | The administration of the site lists the plugins that work for the whole site. Scripts of the others were loaded there too | Only plugins with `siteWide`, and themes, bring scripts and menu entries to the administration. None that comes with OJS is `siteWide`, and the empty list says where the others are | A menu entry of a journal's plugin led to nothing there | fix | `EditorialPlugins::belongsHere()` |
| P8 | The history of a submission knows only events of OJS, or a plugin writes the number of another one | `SubmissionLogEvent::PluginEvent` with a message of the plugin | | choice | `EventText` |
| P9 | Notifications of plugins have no preference, and all share one type | An enum of the plugin with numbers of its own. Users find them among their preferences, in the API as `funding:reportDue` | An email that nobody can stop is a nuisance | choice, please review | `NotificationTypes` |
| P11 | The native XML knows nothing of fields of plugins | They are in a processing instruction, `<?ojs-plugin-fields {…}?>`. The file stays valid, other installations pass over it, and values that the form would refuse are left out with a warning | An article that moves to another journal lost them. The format has no element for it, and another one would not be valid in 3.6 | choice, please review | `NativeXml\PluginFields` |
| P12 | A class given to `listen()` ran at once, also with `ShouldQueue` | As in Laravel | A slow service kept editors waiting | fix | `Plugin::listen()` |
| P13 | A plugin keeps an incomplete draft or version back, but afterwards everything can be taken away again | The event `CheckingMetadata`. What was missing before does not keep anybody from another correction | The rule for the core's own metadata | fix | `WritesVersion::checkTexts()` |
| P14 | `ojs:search:rebuild` built the index without the plugins of the journal | With them, and `SearchComposing` for more texts | There was no current journal | fix | `UpdateSearchIndex` |
| P15 | The description of the API did not say what can be sent for a version, and nothing of the fields of plugins in requests | All that somebody with every permission can send, with all installed plugins | The rules could not be asked for without a submission | fix | `ExampleRoute` |
| P16 | An error in a plugin that shows something takes the whole page away | The part is left out and the error is in the log. That holds for slots, blocks, listeners to `HeadComposing` and classes that nobody can make, not for actions, where a listener can refuse, nor for the rules by which authors post on a server | Readers should not lose the article because a counter fails | fix | `OptionalParts` |
| P17 | A plugin is loaded wherever its directory lies | `plugin.json` has to say for which applications it is. In the others it leaves no trace, and one that says nothing is not loaded | A plugin for articles must not start in a press | choice | `Manifest::fromFile()` |
| P20 | An old plugin that is installed by hand does nothing, or takes pages away | An archive of 3.x is refused, with the section of the guide that says how to change the plugin | | better | `PluginInstaller` |
| P21 | The gallery knows for which versions a plugin is | The plugin says so itself, with `compatible`. Installing refuses another version, an update of the application only names the plugin | A site should not lose a plugin that may well work | choice | `Manifest::isTriedWith()` |
| P22 | Removing a plugin leaves its settings and tables | The same, and the command says so. What comes with the application cannot be removed, see P440 | It can come back | same | `RemovePlugin` |
| P23 | A plugin that cannot be read is missing from the list | The list of plugins names its directory, and `plugin:list` says what is wrong | | better | `PluginManager::unreadable()` |
| P24 | A task of a plugin that fails in one journal ends for all | The others have their turn, then the task counts as failed | One journal should not keep the reminders of all others back | fix | `Plugin::repeat()` |
| P25 | A version that is as old as the installed one or older is refused | It is installed, and the command names the version it replaces | Whoever runs the server can go back after a bad release | choice | `PluginInstaller` |
| P440 | A plugin of others lies beside those that come with the application, so one can be deleted in place of the other | `plugin:install` and `plugin:remove` use the directory `installed-plugins`. What came with the application cannot be removed. If somebody installs a newer one of the same name, it is taken, and the one of before is back when it is removed | `plugin:remove doaj` deleted a part of the release | choice | `config/pkp.php`, `PluginInstaller` |
| 382 | | A tool that cannot say its title or what it does is left out of the list of tools and noted in the log. The others can be used | One broken plugin does not close the page | choice | `Tools`, `ToolController` |
