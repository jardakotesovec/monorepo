# Decisions: core, permissions, platform

## Permissions

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 10 | "Not allowed" is answered with 401 | 403. Somebody who is not signed in gets 401, also where it would be 403 afterwards | A client can now tell "sign in" from "no" | fix | `ProblemDetails` |

## Platform

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | A missing translation shows `##key##` | Falls back to the language of the journal, then of the site | Most translations are incomplete; readers should not see keys | choice | `Translator` |
| 53 | An unknown element such as "<methods>" in a reference or title takes away all the text behind it | Only the sign goes, the text stays. What scripts, styles and embedded pages contain is still removed | People write "<" as a sign | fix | `Html` |
| 22 | Plugins enabled for a journal are not active in queued jobs and commands | They are | Fields and listeners were missing there | fix | `CurrentJournal`, `PluginManager` |
| 23 | An API answer silently ignores properties it does not know | 422 with the name of the property | Typing mistakes went unnoticed | choice | `ApiRequest` |
| 24 | Sending an empty value or leaving it out are often the same | Left out: unchanged. `null`: emptied | Some values could never be cleared | fix | `Model::patch()` |
| 25 | Sites on 3.3 to 3.5 upgrade directly | They upgrade to 3.6 first | Keeping twelve years of migrations alive would keep the old code alive | choice | `ojs:upgrade` |

## Signing in, addresses, uploads

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 45 | Addresses with and without `index.php` depend on a setting | Always written without. Those with `index.php` lead to them for good (301) | Printed links and DOIs must not break | choice | `RewriteUrl` |
| 47 | An id in an address that is no number, or too large, is a server error on PostgreSQL | 404, for every route | The parameters that are ids are listed once | fix | `RouteServiceProvider` |
| 48 | MySQL reads as it was at the beginning of a transaction (REPEATABLE READ), also after waiting for a lock | READ COMMITTED on MySQL and MariaDB, as on PostgreSQL | With the default a reviewer was assigned twice by two editors. A server with `binlog_format=STATEMENT` refuses to write with it; the default since MySQL 5.7 is ROW | fix | `config/database.php` |
| 49 | The API was described by hand in `docs/dev/swagger-source.json`, which was out of date | The description is written by a command from the code, plugins included. No page shows it: that of Scramble loads scripts of another site into the address of the journal, and writing the document takes more memory than a request may use | It cannot disagree with the code | choice, please review: the release can publish the document on docs.pkp.sfu.ca | `App\OpenApi\Document` |
| 50 | Dates have names of two styles in the old API and in the first version of this one: `dateSubmitted`, `createdAt`, `dateDue` for a day and for a moment | A moment ends in `At` (`submittedAt`), a day in `Date` (`dueDate`, `publicationDate`), the ends of a period in a filter in `From` and `Until`. Columns and stored settings keep their names | The name says whether there is a time. Nobody uses the new API yet, so it costs nothing now | choice, please review | conventions, `DocumentTest` |
| 51 | What is yes or no is called `enabled`, `masthead`, `viewable`, `isPublished` … | It begins with `is`, `has` or `can`. Settings of the journal and site keep their names (`paymentsEnabled`, `enableDois`), and so do verbs (`hideAuthor`) | A program can tell from the name what it gets. The settings are known by their names from the old version | choice, please review | conventions |
| 52 | A payment that is not paid yet is a "queued payment" in the code and an open one on the pages | `OpenPayment`, table `queued_payments` as before | One name for one thing | choice | `OpenPayment` |
