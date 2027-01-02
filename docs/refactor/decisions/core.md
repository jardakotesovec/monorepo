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
| 22 | Plugins enabled for a journal are not active in queued jobs and commands | They are | Fields and listeners were missing there | fix | `CurrentContext`, `PluginManager` |
| 23 | An API answer silently ignores properties it does not know | 422 with the name of the property | Typing mistakes went unnoticed | choice | `ApiRequest` |
| 524 | A form that is refused answers 400 | 422, with the messages by field | As every form in Laravel | choice | [conventions](../conventions.md) |
| 24 | Sending an empty value or leaving it out are often the same | Left out: unchanged. `null`: emptied | Some values could never be cleared | fix | `Model::patch()` |
| 25 | Sites on 3.3 to 3.5 upgrade directly | They upgrade to 3.6 first | Keeping twelve years of migrations alive would keep the old code alive | choice | `ojs:upgrade` |

## Signing in, addresses, uploads

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 45 | Addresses with and without `index.php` depend on a setting | Always written without. Those with `index.php` lead to them for good (301) | Printed links and DOIs must not break | choice | `RewriteUrl` |
| 47 | An id in an address that is no number, or too large, is a server error on PostgreSQL | 404, for every route | The parameters that are ids are listed once | fix | `RouteServiceProvider` |
| 48 | MySQL reads as it was at the beginning of a transaction (REPEATABLE READ), also after waiting for a lock | READ COMMITTED on MySQL and MariaDB, as on PostgreSQL | With the default a reviewer was assigned twice by two editors. A server with `binlog_format=STATEMENT` refuses to write with it; the default since MySQL 5.7 is ROW | fix | `packages/core/config/database.php` |
| 49 | The API was described by hand in `docs/dev/swagger-source.json`, which was out of date | The description is written by a command from the code, plugins included. No page shows it: that of Scramble loads scripts of another site into the address of the journal, and writing the document takes more memory than a request may use | It cannot disagree with the code | choice, please review: the release can publish the document on docs.pkp.sfu.ca | `Pkp\Core\OpenApi\Document` |
| 50 | Dates have names of two styles in the old API and in the first version of this one: `dateSubmitted`, `createdAt`, `dateDue` for a day and for a moment | A moment ends in `At` (`submittedAt`), a day in `Date` (`dueDate`, `publicationDate`), the ends of a period in a filter in `From` and `Until`. Columns and stored settings keep their names | The name says whether there is a time. Nobody uses the new API yet, so it costs nothing now | choice, please review | conventions, `DocumentTest` |
| 51 | What is yes or no is called `enabled`, `masthead`, `viewable`, `isPublished` … | It begins with `is`, `has` or `can`. Settings of the journal and site keep their names (`paymentsEnabled`, `enableDois`), and so do verbs (`hideAuthor`) | A program can tell from the name what it gets. The settings are known by their names from the old version | choice, please review | conventions |
| 52 | A payment that is not paid yet is a "queued payment" in the code and an open one on the pages | `OpenPayment`, table `queued_payments` as before | One name for one thing | choice | `OpenPayment` |
| 310 | Where a press or a server changed only the English text, other languages show the translation of lib/pkp, which may say something else | A translation belongs to one English text. Where a later directory of `.po` files has another English text, translations from an earlier one are left out, and people read English until somebody translates it there. Where the translation says the right thing all the same ("Veröffentlicht" for "Posted"), it is copied into the directory of the application | A wrong text is worse than an English one | fix | `PoLoader`, `readLocale()` in `translations.js` |
| 311 | Translations that wait for somebody to look at them ("fuzzy") are shown | The same, in OJS, OMP and OPS. The mark stays, so Weblate asks for them. Taken over from 3.6 only for the same message, and not with a variable that English does not have or with journals in a press or a server | About 5,300 texts are marked, and most are right | same | `PoLoader`, `takeTranslations.mjs` |
| 312 | Many translations are missing though another message, or another application, has the same English text translated | They are taken from there, if all of 3.6 agrees on one. Single words only if two messages agree. Where a press or a server had its own translation of a text that is now in the core, that of the core is shown | One text, one translation | better | `takeTranslations.mjs` |
| 313 | Translations stay when the English text gets another meaning | 16 of them are removed in all languages, listed in `docs/shared-core/for-translators.md`. Those where only a mistake or a detail of the English was corrected stay | They said what the program does not do any more | fix | `*/lang` |
| 314 | French says "la revue" and "un article" in texts that OMP and OPS share | It names neither. Changed by hand in the core and marked for the translators. In other languages such texts are only counted | A press has no articles. The other languages need somebody who speaks them | fix, please review | `packages/core/lang/fr*`, `for-translators.md` |
| 315 | Nobody notices a message without a text, or one with the words of another application | `npm test` finds both, for English and French. `node packages/core/resources/js/build/checkTexts.mjs omp` names them | | choice | `texts.js` |
