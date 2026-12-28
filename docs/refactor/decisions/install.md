# Decisions: installation and operation

Numbers such as "05 no. 48" are rows in the study. How to run a server is in [operation.md](../operation.md).

## Installing and upgrading

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 4 | Upgrading leaves jobs in the queue that no code can run any more | `ojs:upgrade` refuses while jobs are waiting, or deletes them with `--discard-jobs` | Emails and deposits would be lost silently | fix | `Upgrade` |
| 5 | | Upgrading from 3.6 signs everybody out | Sessions have another format | choice | `Upgrade::adopt()` |
| 6 | | `ojs:upgrade` can be run at any time. It also brings the default texts of the emails up to date | One command for every release | choice | `Upgrade`, `EmailTexts` |
| 7 | A journal that sends no acknowledgement to authors has no setting | The setting is `off`. A migration writes it for existing journals | A missing setting now means the default, which is on (05 §4) | fix | `2026_02_02_000102` |
| 50 | | `ojs:install` writes `.env` only after it has checked the server and the database. Without a terminal it names the options that are missing | A wrong password for the database left a configuration that the next try did not change | fix | `Install` |
| 51 | | `ojs:upgrade` refuses while the configuration is in the cache | It could be that of the last version | choice | `Upgrade` |
| 52 | An upgrade that was stopped cannot go on | Every migration can run again | MySQL cannot undo changes of tables | fix | `database/migrations` |
| 53 | | An upgrade from 3.6 reads all articles again for the search, by jobs | The old index has no keywords and subjects | fix | `Upgrade` |

## Journals

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 10 | Creating a journal is not in a transaction (05 no. 56) | One transaction. The directories are created at the end, so a server that does not allow it says so at once | No half journals | fix | `CreateJournal` |
| 11 | Whoever creates a journal gets the first manager role the database returns | "Journal manager" | | fix | `CreateJournal::makeManager()` |
| 12 | A default without translation is stored as `##key##` or in English | It is not stored, so the reader gets another language | | fix | `DefaultText` |
| 13 | Default texts contain the old name and address after a change (05 no. 58, suggestion: placeholders) | Those that nobody has edited are written anew, edited ones stay | No placeholders that every editor and theme has to know | choice, please review | `JournalDefaults::renewTexts()` |
| 14 | Deleting a journal runs in the request and stops half way after an error | It goes offline at once, a job deletes it in one transaction. If this fails, the journal is offline but complete | It can take minutes | fix | `DeleteJournal`, `DeleteJournalJob` |
| 16 | The search for journals ignores the name (05 no. 57) | Name, abbreviations and path, not the description | | fix | `JournalList` |
| 17 | Paths `index` and `api` can be chosen | Refused | The journal could not be reached | fix | `SaveJournalRequest` |
| 18 | A deleted component keeps its key for ever, whatever it was (U58 A3) | One of the journal is really deleted (it has no files) and its key is free. One that came with the application is hidden and keeps it | It can come back with "Restore Defaults" | fix | `GenreController::destroy()`, `SaveGenreRequest` |
| 19 | "Multimedia" is a dependent and a supplementary file (U58 A4) | Dependent only, in new journals and after "Restore Defaults". Existing journals keep what they have | | fix, please review | `database/data/genres.php` |

## Languages

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | A change of the site's languages removes languages of submissions from the journals (05 no. 48) | It touches only the website and the forms of journals | They are independent | fix | `SiteLanguages` |
| 21 | Removing a language from the site deletes the email texts that journals wrote in it (05 no. 50) | They stay | | fix | `SiteLanguages::remove()` |
| 22 | The main language of a journal can be removed from the site, the journal then gets that of the site | Refused with 409 | A manager should choose | choice | `SiteLanguages::ensureNotNeeded()` |
| 23 | Language lists are saved whole, two people overwrite each other (05 no. 49) | One switch at a time, under a lock | | fix | `JournalLanguages` |
| 24 | Another main language of the site copies the names of all users into it | Nothing is copied. A name falls back to another language when it is shown | Copies become outdated | choice | `SiteLanguages::makePrimary()` |
| 25 | A new language for forms fills in default texts everywhere | Only where the text in the main language still is the default | "Letters" would be called "Articles" in the new language | fix | `JournalDefaults::translate()` |
| 26 | The language somebody chose is forgotten with the session, and every page overwrites it (U57 A20) | A cookie for a year. Only an address that names a language changes it | | fix | `SetLocale` |
| 27 | A new main language of a journal leaves names and default texts empty that were never written in it | They are filled as with a new language for forms | The names of roles and components were missing in the language that all fall back to | fix, please review | `JournalLanguages::update()` |
| 28 | On the pages of the site a journal without a name in the language of the page has none, or one in any language (U57 A10) | Its name in its own main language | | fix | `Journal::mainLocale()` |
| 29 | Marked as incomplete are languages with less than 90 % of the texts | The same. At the moment all are: the texts of the new interface are not translated yet | | same | `PoLoader::completeness()` |

## Settings

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 30 | One address for all 200 settings of a journal, everything is validated | Groups, and only what is sent is checked (05 no. 54) | A block of a removed plugin made every save fail | fix | `JournalSettingsGroup`, `UpdateJournalSettingsRequest` |
| 31 | The DOI prefix has to be sent with every change | It has to be there | | fix | `checkDois()` |
| 32 | The name and the address of the support contact are required in the form only (05 no. 90) | Optional everywhere. Without it the email that confirms a new account comes from the principal contact, like all others | New journals have none, and other forms could not be saved without it (U07 A3) | choice, please review | `Journal::fields()`, `ConfirmEmailForJournal` |
| 37 | The journal's main language is always a language for submissions | Only if it is chosen or is the default for submissions | The settings say so | fix | `Journal::submissionLocales()` |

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
