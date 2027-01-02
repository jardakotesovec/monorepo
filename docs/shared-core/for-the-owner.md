# What people will notice

What differs from 3.6 on purpose, collected at the end of wave 10 (2026-12-30), the most important first. Faults of 3.6 that are only repaired are not here: they are in the decisions with the status "fix".
Not in the lists below: scripts of a journal that expect the jQuery of the theme stop working.
**?** marks what waits for a decision. Behind each line is where the decision stands: `install 160` is no. 160 of [docs/refactor/decisions/install.md](../refactor/decisions/install.md), `omp` and `ops` are in [decisions/](decisions/).

## All three

1. Themes and plugins of 3.x do not run. They have to be ported, as [themes.md](../refactor/themes.md#porting-a-theme-of-version-3) says. Until then a context has the default theme, and the upgrade names what is missing.
2. **?** No plugin gallery and no upload in the browser: `php artisan plugin:install`, `plugin:list`, `plugin:remove`.
3. **?** Databases older than PostgreSQL 13, MySQL 8.0 and MariaDB 10.6 are refused, before anything changes (install 320).
4. The settings of the server are in `.env` in place of `config.inc.php`; `{app}:config:convert` makes one from the other. The API has a new version, v2, with other names (core 49 to 51).
5. **?** Google Analytics loads only after a reader has agreed (interop R110).
6. **?** Who can publish: managers, and the section editors who are assigned and decide. Assistants cannot (core 5).
7. **?** Notifications have one choice for each kind: off, notification, email, both (ui 8).
8. All files of the workflow are in one table, and lists of users, sections and the like have a menu in each row in place of arrows and icons.
9. DOIs are filtered by one thing at a time (U45, ops 359).
10. **?** OAI-PMH answers `badArgument` when it is asked for a value that no set, format or identifier can have (business 330).
16. **?** The pages that show a full text, and the texts in HTML, ask search engines not to list them; only the page of the work is found. In 3.6 they can be listed, and Google Scholar may miss a text that exists only in HTML (site 452, omp 549).

## OJS

1. New journals start with the theme Eidos, not with the default theme. Journals that are upgraded keep the default theme.
2. **?** XML galleys are not shown with Lens any more, they are saved. The upgrade names the journals that used it (interop R112).
3. **?** Pages about subscriptions are there whenever the journal requires them, also without payments (site, Subscriptions 1).
4. Who may not read a file gets a page with the prices and the way to buy it, not the login.
5. A subscription that waits for its payment can be paid from the list.
6. **?** Articles that were published ahead of their issue stay online when the issue is unpublished (content 4).
7. **?** The Crossmark button is a block that has to be chosen in the options of the theme after the upgrade (interop R6).
8. **?** An old version of an article shows its own title, and search engines are led to the current one (site, Articles 4).
9. **?** "Schedule For Publication" is on the page "Production" only from the stage of production on (U33 A4).
10. **?** Static pages become custom pages at the same address (site, Categories and texts 20).
11. **?** The default theme shows the amendment notice of a version, such as "Amendment Notice: Retraction", above the abstract. In 3.6 only editors see it (site 511). The same for books and preprints.

## OMP

1. New files of a press are free to read until somebody sets a price, also in a press that sells (**?** omp 195).
2. **?** Authors can answer the reviews in the internal and the external review. 3.6 has the emails for it but no page; the other way is to take it out of a press altogether (omp 341).
3. A scheduled book goes online within the hour of its day, not once a day, and the window says so before (omp 1, 5).
4. One switch makes a format visible, in place of "approved" and "available" (omp 8).
5. Sales work only while payments are switched on. "Payments" in the menu confirms those that were made by hand, and a purchase stays valid in later versions (omp 193, 196, 198).
6. **?** ONIX: another tax than zero is left out without its amount, a price of 0 is "free of charge", a measure without a unit is left out. Warnings say so (omp 242, 246, 345).
7. **?** The import of books from CSV takes all lines or none, and names every mistake (omp 255).
8. **?** Reviewers are asked for a recommendation, as in a journal. Without an active one they are not asked (omp 48).
9. **?** "Request Revisions" in the internal review asks about a new round (omp 304).
10. Authors choose the series at the start and see it above the wizard. Later only editors change the kind of the book (omp 340).
11. **?** The home page and the catalog right after it count as one view (omp 50).
12. **?** Categories in "Browse" stand below the one that they belong to (omp 211).
13. **?** A chapter is cited with its own authors, and its page has tags of its own for search engines (omp 214, 215).
14. Nothing about a book goes to ORCID, as in 3.6. The menu does not offer it any more (**?** omp 199).
15. **?** The extracts of the code lists and of Thema need a word from EDItEUR before a release (omp 170, 171).

## OPS

1. **?** A preprint with a date to come goes online on that day. Those that were overdue in 3.6 are not posted by the upgrade: the moderators get them back (ops 1, 11).
2. Whether authors can post by themselves is a setting of the server, off at first. A plugin can add rules (ops 8, 45).
3. **?** A licence and the answer about the relation are required to submit (ops 13).
4. **?** English texts say "moderator" where 3.6 says "editor" (ops 353).
5. HTML galleys open in the page with their pictures, 3.6 only saves them (**?** ops 150).
6. **?** A declined preprint opens at "Production", where it can be taken back or deleted, and cannot be posted before that. The same holds in OJS and OMP (ops 351).
7. **?** Moderators get the monthly email about preprints that nobody touched (ops 357).
8. Everything about reviews, revisions, copyediting and assistants is gone from forms, filters and emails (ops 48, 311, 352, 360).
9. **?** Crossref gets the references and the places of the files as well (ops 234).
10. **?** A server has pages for readers, authors and librarians, if somebody writes the texts (ops 44).
11. **?** The upgrade deletes three columns that a server never used (ops 21).

## Of the upgrade

1. **?** Rows that no version can read are repaired: an unknown role becomes a reader, an unknown kind of review an anonymous one, an unknown kind of book a monograph, a published version without a day gets the one on which it was made (install 364, 365, omp 360).
2. In MySQL and MariaDB the tables stay in `utf8mb3`, without emoji, until `{app}:database:utf8mb4` is run (install 321).
3. An edited volume of OMP 3.2 is one again; 3.3 to 3.6 took it for a monograph (omp 361).
4. The search is built anew, which takes a while in a large installation (install 53).
