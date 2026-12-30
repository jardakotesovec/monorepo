# What OJS does against 3.6

OJS was compared with 3.6 when it was the only application: [docs/refactor/parity](../../refactor/parity) has a file for each spec, with every scenario, rule and known fault. Then the core was taken out of it, OJS moved to `apps/ojs`, and the default theme came. P33 tried it again on 2026-12-29, with both applications side by side on the same data, by the scenarios of `<e2e>/docs/specs`.

Nothing got worse, except the faults below, which are repaired. The rows of the lists in `allowed/`, which are not in this copy, for the default theme were all confirmed by somebody who did not build them. P33 read the other lists too: each row names a decision that exists, or says what 3.6 does wrong.

## Repaired

All of it is in the core or in ui-library, so OMP and OPS have it, too.

| What | Spec | Where |
|---|---|---|
| "Start A New Submission" was not marked in the menu while one was in the wizard | U21 | `editorial/menu.js` |
| After a review was sent, leaving the page asked whether to throw away what was not saved | U28 | `BuiltForm.vue` of ui-library |
| "Make a New Submission" at the end of a registration led to an address that does not exist, in every theme | U02 | `auth/registered.blade.php` of the core and of the default theme |
| Old addresses that 3.6 still answers were not known: `submission/wizard/2?submissionId=5` and `admin/index` | U21, U61 | `editorial/routes.js`, `siteRoutes.js` |
| OAI-PMH repeated values that no set, format or identifier can have. The answer was escaped but did not fit the schema of the protocol | U19 | `OaiRequest`, business 330 |
| An empty `set=` was a set that does not exist. It counts as none again, as it did before the core was taken out | U19 | `OaiRequest` |
| The order of the journals could not be saved since the core was taken out: the page called the list by another name than the API. It is `contextIds` in every application now, and the browser journey changes the order | U59 | `OrderRequest` |

## How each spec was tried

After that, somebody else drew thirty scenarios by a random generator from all that are for OJS, and did them on both sides: U03.12, U05.11, U07.10, U07.11, U09.1, U13.4, U19.8, U19.10, U20.6, U21.1, U24.2, U28.3, U34.8, U35.8, U36.10, U37.6, U40.1, U42.9, U45.17, U47.2, U48.7, U49.18, U53.1, U59.1, U59.5, U60.2, U63.11, U64.1, U66.5, U76.2. Of U09.1, U19.10, U48.7 and U63.11 only a part was done on 3.6, and U76.2 not at all, as Eidos is not in it. U59.5 found the order of the journals.

- **Used:** the main path and exceptions were done in a browser, on both sides or on ours with 3.6 or the spec beside it.
- **Seen:** the pages were opened on both sides and their texts, buttons and choices compared, but not everything was saved.
- **Read:** only `run.sh`, `look.sh`, `actions.sh` or the tests. Nobody worked with it again.

| Spec | | What was tried |
|---|---|---|
| U01 | used | Login with the name and the email address, the old password after a new one was chosen. Not: "Login As" |
| U02 | used | Registration with every error and without one, lost password, a link that was used already. Not: confirming the address by email |
| U03 | used | All tabs, a picture. Not: confirming a new email address |
| U04 | read | The real ORCID was not asked |
| U05 | seen | Tasks, unread and read. The settings of emails were opened |
| U06 | used | Inviting somebody with and without an account, accepting, a link that was used, errors |
| U07 | used | The pages about the journal, a journal that is closed, as five kinds of users |
| U08 | used | Every link that a guest, author, reviewer, editor and administrator can reach was followed |
| U09 | used | A page of one's own in the menu. Blocks were opened only |
| U10 | used | Changing the theme and its options. The wizard for a new journal |
| U11 | used | A highlight of the site |
| U12 | used | Types, a picture, the email to all, an end, deleting. Of the site only the settings |
| U13 | used | The page of an article, files, versions, what nine to twelve kinds of users may read |
| U14 | used | Writing a comment with HTML in it, approving it |
| U15 | seen | Search with and without results. No list with several pages |
| U16 | seen | The form. The assignment of editors by category has tests only |
| U17 | used | A new order, the form |
| U18 | read | |
| U19 | used | Some 700 requests with unexpected characters in every argument, and new tests |
| U20 | used | Tags, the plugin off and on again |
| U21 | used | The whole wizard, leaving it and coming back |
| U22, U23 | used | Lists, filters and search of each role |
| U24 to U28 | used | A submission from the author to the decision: rounds, reviewers, reminders, changes, cancelling, thanks, decisions |
| U29 | used | A form with an item, its preview |
| U30 | used | Asking for a response, writing it |
| U31 | seen | |
| U32, U33 | used | Copyediting and production to the publication |
| U34 | used | The decisions about submission 24 of the example with their emails. Of all others the steps. "Recommend only" by the browser journeys |
| U35 | used | Assigning somebody with a message, removing |
| U36 | used | Uploading, revisions, who sees which file |
| U37 | used | A task and a discussion with their emails |
| U38 | used | The log after each of these steps |
| U39 | seen | |
| U40 | used | Title, abstract, metadata |
| U41 | used | An organisation as contributor, order, preview |
| U42 | used | What a reviewer sees of them, with the author disclosed and anonymous |
| U43 | read | The real registries were not asked |
| U44, U45 | used | The lists and their filters, DOIs of peer reviews: assigned by a decision, by "Mark as Complete" and by hand, removed again. Nothing was sent to an agency |
| U46 | used | Adding, order, a galley in HTML with a picture |
| U47 | used | Uploading, linking and unlinking files, several at once |
| U48 | seen | The JATS XML is the same. In the editor for the text nothing was written |
| U49 | used | At once, on a day to come, without an issue, a new version, withdrawing |
| U50 | used | Creating, errors, covers, galleys, publishing with emails, order, deleting |
| U51 | used | Types, subscriptions by hand and bought, renewal, an institution by its IP address, an end. The reminders have tests |
| U52 | used | Fees, a wrong amount, buying an article, the publication fee paid, waived and open. Nothing was sent to PayPal |
| U53 | used | Adding, a proposed name, a password that must be changed, closing an account. The window for merging was only opened |
| U54, U55 | used | The form of a role, an email to everybody with a role |
| U56 | seen | The list with its filters and search |
| U57 | seen | The editorial interface and both themes from right to left, in Arabic |
| U58 | seen | |
| U59 | used | The form with errors, a new journal, changing and deleting it, the order |
| U60 | used | Highlights, bulk emails |
| U61 | used | A job that failed (made up) |
| U62 | seen | The list. No plugin was installed |
| U63 | used | Native XML out and in again, users out and in, PubMed. Nothing was sent to DOAJ |
| U64, U65 | seen | Pages, and with `run.sh --usage` all numbers: 148 rows are the same |
| U66 | used | Adding, renaming and deleting one that has a subscription. Its addresses of the network were tried with U51 |
| U67 | read | |
| U76 | used | Eidos as guest, author and subscriber: all links, announcements, search, subscriptions, from right to left. `compare.sh` finds no difference from its baseline |

U68 to U75 are about OMP and OPS.

## What looks different and is meant so

These were seen again and have a decision, or are too small for one:

- Who may not read a file gets a page with the prices and the way to buy it. 3.6 leads to the login or to the page of the article.
- A subscription that waits for its payment can be paid from the list. 3.6 has no button for it.
- The payment that somebody announces goes to the contact for subscriptions.
- Dialogs say "Yes" where old ones of 3.6 say "OK", and the button for an email to a role says "Send Email" in place of "Save".
- Editors of a section stand in the order of their family names, those of 3.6 in the order in which they were assigned.
- The box "Will not be included in the indexing of the journal" of a section is gone, as nothing reads it (U17 A3).
- 3.6 offers "Schedule For Publication" on the page "Production" also while a submission has not come there. Ours offers it there from the stage of production on (U33 A4). Before that it is on the pages of the publication, please review.
