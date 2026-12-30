# Decisions: installation and operation

Numbers such as "05 no. 48" are rows in the study. How to run a server is in [operation.md](../operation.md).

## Installing and upgrading

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 4 | Upgrading leaves jobs in the queue that no code can run any more | `ojs:upgrade` refuses while jobs are waiting, see no. 163. With `--discard-jobs` it goes on and deletes those that this version cannot run | Emails and deposits would be lost silently | fix | `WaitingJobs` |
| 5 | | Upgrading from 3.6 signs everybody out | Sessions have another format | choice | `Baseline::adopt()` |
| 6 | | `ojs:upgrade` can be run at any time. It also brings the default texts of the emails up to date | One command for every release | choice | `Upgrade`, `EmailTexts` |
| 7 | A journal that sends no acknowledgement to authors has no setting | The setting is `off`. A migration writes it for existing journals | A missing setting now means the default, which is on (05 §4) | fix | `2026_02_02_000102` |
| 50 | | `ojs:install` writes `.env` only after it has checked the server and the database. Without a terminal it names the options that are missing | A wrong password for the database left a configuration that the next try did not change | fix | `Install` |
| 51 | | `ojs:upgrade` refuses while the configuration is in the cache | It could be that of the last version | choice | `Upgrade` |
| 52 | An upgrade that was stopped cannot go on | Each of our migrations can run again. The step to 3.6 cannot, see no. 261 | MySQL cannot undo changes of tables | fix | `database/migrations` |
| 53 | | An upgrade from 3.6 reads all articles again for the search, by jobs | The old index has no keywords and subjects | fix | `Upgrade` |
| 60 | A database that began with 3.3, 3.4 or 3.5 keeps shorter columns, other keys and missing indexes for ever | The upgrade gives it the tables of a new installation. Tables that nobody reads any more stay | `publications.created_at` had no default there, so no submission could be made. Nobody could know what a migration would find | fix | `2026_02_10_000001`, `TableRepair` |
| 62 | Vocabularies for the languages of articles (3.4 and older) stay in the database and are not read | Deleted | No model knows them, so whoever read all vocabularies got an error | fix | `2026_02_10_000002` |
| 162 | The page asks for all languages of the site | Only for the main one, the others are a click in the administration | Texts of emails exist in all of them, so nothing is lost | choice | `install/form.blade.php` |
| 163 | | Before it goes from one version to another, `ojs:upgrade` wants the queue to be empty. Jobs whose time comes later may stay if this version can run them. Run again for the same version, only those count that nobody can do | A job is stored with the names of its classes. When one of them moves, the job is lost | fix | `WaitingJobs`, `JobPayload` |
| 164 | | `ojs:upgrade` counts the rows of the tables that hold submissions, people, files, issues and what belongs to them, before and after it, and names those that have fewer | Whoever upgrades should not hear of a loss from somebody else | choice | `Census` |
| 165 | | The first upgrade gives a journal whose theme is missing the theme `default` and names the theme and the journal. Later a missing theme keeps its setting, and readers see the usual one | A theme may come back with its next version | choice | `OldPlugins::replaceThemes()` |
| 271 | A theme is stored with the name of its directory, `defaultManuscript` | The first upgrade writes `default-manuscript`, the name that a ported theme has, if there is one | Names of plugins have no capitals. Themes that were ported before the upgrade stay chosen | choice | `OldPlugins::replaceThemes()` |
| 166 | `tools/stampIdentityMetadata.php` writes the name and publisher of a journal to what was published before 3.6 | `ojs:identity`, with the same choices. It shows first what it is going to write | | same | `RewriteIdentity` |
| 167 | A new site has no title until somebody writes one | Its title is the name of the software | Pages and emails would begin with nothing | choice | `InstallSite` |
| 168 | The plural names of the roles are there, but a new journal does not get them | It gets them | | fix | `ContextDefaults` |
| 260 | The code of a version upgrades from all earlier ones, which are about 38,000 lines of migrations | From 3.3, 3.4 and 3.5 the code of 3.6 itself does the first part, frozen, in the upgrade tools beside the release | PKP has tested and repaired it for years. Nobody could check migrations that we write anew. The release stays small, and the tools are deleted afterwards | choice | `LegacyStep`, `bin/upgrade-tools.sh` |
| 261 | An upgrade that stopped is tried again on what it has left | If the tools stop, the command refuses until the backup is restored. If they only found something to correct first, such as logs of usage of 3.3 that wait, it can be run again | Half of a migration is worse than a backup | fix | `LegacyStep::isUnfinished()` |
| 262 | | The tools read a configuration that is made for them, outside of their directory and only readable by its owner, and deleted at the end, also when somebody stops the command. They send no emails and ask no other server. The list of ROR and the file for countries come later | It holds passwords. An upgrade must not depend on others | choice | `LegacyConfig` |
| 263 | The number of the version says what an upgrade has to do | It is written down in the database: the first migrations have the batch 0 if it began with version 3, and no version is the current one until the first upgrade has reached its end | This version may be called 3.6, as the last one in development was | choice | `Baseline::adopt()`, `OldContexts::exist()` |
| 264 | Formats of dates for `strftime()`, also with words as in "%d de %B", places such as "Port of Spain" as time zone, and `smtp = On` in the `config.inc.php` of 3.3 | `ojs:config:convert` turns them into what they are called today | Dates would have been "%Y-%m-%d", and in 3.4 "de" becomes the day and the time zone | fix | `ConfigConverter` |
| 265 | Upgrades with a page | Only with a command | The step to 3.6 takes minutes to hours and must not be interrupted. Whoever has no shell upgrades a copy elsewhere | choice, please review | `Upgrade` |
| 170 | The first section of a server has the policy "Section default policy" | It has none | Readers saw these words | fix | `apps/ops/database/data` |
| 171 | `tools/citationLookup.php` looks up the references that were there before | `ojs:references:lookup`. Repeating it is harmless, so there is no `repair` and nothing to force: `--unfinished` takes also what failed or was lost. `extract` is gone, the lookup begins with it | One command instead of four | better | `LookUpOldReferences` |
| 172 | | A release has no symbolic links, so it can be unpacked everywhere | The packages in `vendor/pkp` are links while somebody develops | fix | `packages/core/bin/release.sh` |

## Journals

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 10 | Creating a journal is not in a transaction (05 no. 56) | One transaction. The directories are created at the end, so a server that does not allow it says so at once | No half journals | fix | `CreateContext` |
| 11 | Whoever creates a journal gets the first manager role the database returns | "Journal manager" | | fix | `CreateContext::makeManager()` |
| 12 | A default without translation is stored as `##key##` or in English | It is not stored, so the reader gets another language | | fix | `DefaultText` |
| 13 | Default texts contain the old name and address after a change (05 no. 58, suggestion: placeholders) | Those that nobody has edited are written anew, edited ones stay | No placeholders that every editor and theme has to know | choice, please review | `ContextDefaults::renewTexts()` |
| 14 | Deleting a journal runs in the request and stops half way after an error | It goes offline at once, a job deletes it in one transaction. If this fails, the journal is offline but complete | It can take minutes | fix | `DeleteContext`, `DeleteContextJob` |
| 16 | The search for journals ignores the name (05 no. 57) | Name, abbreviations and path, not the description | | fix | `ContextList` |
| 17 | Paths `index` and `api` can be chosen | Refused | The journal could not be reached | fix | `SaveContextRequest` |
| 18 | A deleted component keeps its key for ever, whatever it was (U58 A3) | One of the journal is really deleted (it has no files) and its key is free. One that came with the application is hidden and keeps it | It can come back with "Restore Defaults" | fix | `GenreController::destroy()`, `SaveGenreRequest` |
| 19 | "Multimedia" is a dependent and a supplementary file (U58 A4) | Dependent only, in new journals and after "Restore Defaults". Existing journals keep what they have | | fix, please review | `database/data/genres.php` |
| 331 | Since the core was taken out, the order of the journals could not be saved: the page sent `contextIds`, the API waited for `journalIds`, `pressIds` or `serverIds` | The API says `contextIds` in every application, as `statistics/context` | One name less that depends on the application. API v2 is not released | fix, please review | `OrderRequest` |

## Languages

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | A change of the site's languages removes languages of submissions from the journals (05 no. 48) | It touches only the website and the forms of journals | They are independent | fix | `SiteLanguages` |
| 21 | Removing a language from the site deletes the email texts that journals wrote in it (05 no. 50) | They stay | | fix | `SiteLanguages::remove()` |
| 22 | The main language of a journal can be removed from the site, the journal then gets that of the site | Refused with 409 | A manager should choose | choice | `SiteLanguages::ensureNotNeeded()` |
| 23 | Language lists are saved whole, two people overwrite each other (05 no. 49) | One switch at a time, under a lock | | fix | `ContextLanguages` |
| 24 | Another main language of the site copies the names of all users into it | Nothing is copied. A name falls back to another language when it is shown | Copies become outdated | choice | `SiteLanguages::makePrimary()` |
| 25 | A new language for forms fills in default texts everywhere | Only where the text in the main language still is the default | "Letters" would be called "Articles" in the new language | fix | `ContextDefaults::translate()` |
| 26 | The language somebody chose is forgotten with the session, and every page overwrites it (U57 A20) | A cookie for a year. Only an address that names a language changes it | | fix | `SetLocale` |
| 27 | A new main language of a journal leaves names and default texts empty that were never written in it | They are filled as with a new language for forms | The names of roles and components were missing in the language that all fall back to | fix, please review | `ContextLanguages::update()` |
| 28 | On the pages of the site a journal without a name in the language of the page has none, or one in any language (U57 A10) | Its name in its own main language | | fix | `Context::mainLocale()` |
| 29 | Marked as incomplete are languages with less than 90 % of the texts | The same. At the moment all are: the texts of the new interface are not translated yet | | same | `PoLoader::completeness()` |

## Settings

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 30 | One address for all 200 settings of a journal, everything is validated | Groups, and only what is sent is checked (05 no. 54) | A block of a removed plugin made every save fail | fix | `SettingsGroups`, `UpdateContextSettingsRequest` |
| 31 | The DOI prefix has to be sent with every change | It has to be there | | fix | `checkDois()` |
| 32 | The name and the address of the support contact are required in the form only (05 no. 90) | Optional everywhere. Without it the email that confirms a new account comes from the principal contact, like all others | New journals have none, and other forms could not be saved without it (U07 A3) | choice, please review | `Context::fields()`, `ConfirmEmailForContext` |
| 37 | The journal's main language is always a language for submissions | Only if it is chosen or is the default for submissions | The settings say so | fix | `Context::submissionLocales()` |

## Operation

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 40 | Tasks that nobody triggers at their minute are skipped, and times are UTC (05 no. 88) | Without cron a missed task runs with the next visitor. Times are in the zone of the site | | fix | `OverdueTasks` |
| 41 | Two switches, for jobs and for tasks | One, `WEB_RUNNER` | It is the same question: is there cron and a worker? | choice | `WebRunner` |
| 42 | A log file for each task, and an email about errors | The last run and its error are in the system information, errors in the log | | choice: should somebody get an email? | `TaskHistory` |
| 45 | The page asks for the newest version and fails without a connection | Asked once a day in the background. `IDENTIFY_FOR_UPDATES` says whether PKP learns the id and OAI address, as before | | fix | `LatestVersion` |
| 47 | Retrying a job of an earlier version fails again, and one that cannot be read stops "retry all" for the others | Refused, with the reason, which the list shows as well: its code is gone, or its data was encrypted with another `APP_KEY`. "Retry all" puts back the others and says how many stay | | fix | `FailedJob::obstacle()` |
| 49 | `sandbox` stops emails only in some places | Emails go to the log, no background work, no question for updates | | choice | `ConfigConverter`, `WebRunner` |
| 56 | Without cron or worker nothing happens and nobody learns why | The pages of the administration say it, if `WEB_RUNNER=false` | | choice | `SystemInformation::warnings()` |
| 57 | | Links begin with `https://` if `APP_URL` does | Behind a proxy that `TRUSTED_PROXIES` does not name they were `http://` | fix | `OperationServiceProvider` |
| 59 | | "Delete caches" and `optimize:clear` also delete compiled translations. They are made again when they are needed | They stayed after an update | fix | `lang:clear` |
| 320 | Version 3 names old databases in its documents, and starts with them | Installing and upgrading refuse a database older than PostgreSQL 13, MySQL 8.0 or MariaDB 10.6, and say so before anything changes | Older ones get no repairs any more, and stop in the middle with an error of SQL | choice, please review | `Requirements` |
| 321 | Tables of version 3 in MySQL and MariaDB have `utf8mb3`: a title with an emoji or a rare Chinese character is refused with an error | They stay so in an upgrade, which says it at its end. `ojs:database:utf8mb4` converts them whenever there is time for it | A large installation takes long, and names that differ only in ß and ss or in an accent can be the same afterwards: then the command names the table and leaves it as it is | choice | `ConvertToUtf8mb4`, `CharacterSet` |
| 322 | In MariaDB the upgrade to 3.5 stores the word "NULL" as the default language of submissions and galleys, and a galley without a language gets it | The default is nothing again, and such rows have no language | Nobody can read a language called NULL | fix | `make_old_databases_like_new_ones` |
| 360 | A row in `jobs` that is no JSON stops the upgrade with an error of PHP | It is counted as a job that waits, and with no name | The upgrade refuses waiting jobs anyway, and says how to get rid of them | fix | `WaitingJobs`, `JobPayload` |
| 361 | The step to 3.6 stops in the middle at a day `0000-00-00`, a list of languages that is missing or cut off, a submission without a language, or a version without a day, and cannot go on | These rows are corrected before it begins: no day, the main language, the day on which the submission came. A column that needs a day gets 1970-01-02. Of `2015-00-00` the year stays | Whoever has them can neither know nor repair them. What 3.6 itself finds and names is left to the user | fix, please review: some values are guessed | `StumblingBlocks` |
| 362 | A text can be stored without a language, a value that has none with one, and lists as PHP has serialized them | The upgrade gives the text to the main language and takes the language from the value; of several values the one in the main language stays. Lists become JSON, and what was cut off is deleted | Otherwise a value that was emptied came back, as the other row was still there | fix | `SettingsRepair` |
| 363 | Readers see codes such as `##default.genres.article##`, which 3.6 has stored where it had no translation | The translation if there is one now, otherwise nothing, and with it the text in another language | | fix | `SettingsRepair` |
| 365 | A published version can have no day | It gets the day on which it was made | Pages, OAI and the order of lists need one | choice, please review | `replace_what_nobody_knows` |
| 366 | Words of the metadata formats MODS, NLM and OpenURL are in `controlled_vocabs` | Deleted | Nothing has read them since 3.2 | choice | `replace_what_nobody_knows` |
| 367 | A database that began with 3.2 or earlier keeps smaller numbers, other indexes and, in PostgreSQL, a counter of galleys that begins at 1: the first new galley has the number of an old one, and is refused | The same tables as in a new installation, and counters that go on after the last row | 3.6 leaves them as they are | fix | `make_databases_from_before_33_like_new_ones` |
| 368 | Some settings of old versions have no use any more | They stay in the database. A list says which and why, and a test finds others | Nothing is lost if somebody asks for one later | choice | `tests/upgrade/not-needed.php` |
| 369 | A dump that names no order of letters gets the one of the server that loads it, such as `utf8mb3_uca1400_ai_ci` in MariaDB since 11.5. Then the step to 3.6 stops with "Illegal mix of collations" | The upgrade refuses before it begins, and says which `DB_COLLATION` belongs into `.env`. The code of 3.6 gets the same one | Two orders of letters cannot be compared in one question to the database | fix | `CharacterSet::otherCollation()`, `LegacyConfig` |
| 370 | Tables of MySQL that are still MyISAM stop the upgrade, with a message that has only commas where their names should be | They become InnoDB before the step to 3.6 | Nobody needs them as they are, and MySQL has done the same with new tables since 2010 | fix | `StumblingBlocks` |
| 371 | An editor or manager who submits a work is its author with that role, in databases of 3.2. The step to 3.6 stops there in the middle, with "check_xor_credit_contributor_role" | They get the first role for authors of the journal, press or server | Only roles for authors say what somebody has contributed | fix | `StumblingBlocks` |
| 372 | The upgrade to 3.6 leaves a job for each work, which reads its files for the search | They are deleted, as the upgrade reads all works for the new search (no. 53) | With 20,000 articles they took a quarter of an hour, and their result was overwritten | fix | `LegacyStep` |
