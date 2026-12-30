# How hard OJS is to read

The aim is in section 6 of plan.md: not harder than at `1608e42c6e`. The owner judges by the guide [core or application?](../core-or-application.md) and by how a reader finds the way, not by a percentage of files (27 December 2026). So the numbers say where to look; the limit of 10 %, which the older sections name, does not hold any more. Counted are the files of PHP that somebody opens until the right place is found and understood, and all their lines.

## At the end: fresh readers and five features (P40, 2026-12-30)

**It is as easy to find one's way as at the start, with fewer lines to read, and new code lands where the guide says.** What is harder now is named
below. Nobody who took part knew the project or this document.

### How it was tried

- **Readers.** Six agents, three for `1608e42c6e`, before the plan began, and three for `f5e6771851`, had the same six questions in another order, and only a copy of the repository: no history, no opinion, nothing that says what the question is about. They could read and search, and not run anything.
- **Builders.** Ten agents, two for each of five features, had a copy of `f5e6771851` with a database of its own. The task was what an editor would write, in two or three sentences, and which applications need it. It did not name the guide, the core, or any class. They could run the tests, PHPStan and the linters, and were asked at the end which document decided, what they looked for in vain, and what is wrong in the documents.
- The right places were written down before the first of them started. What was opened is counted from the record of each run, not from what they said.

**What it cannot say.** They are agents of one language model and not people: they read much faster, do not tire of long documents, and search for words better than somebody who opens a menu. Three for each state show a large difference and not a small one. They saw the owner's rules for git. This document, the plan and the studies had been taken out, so that nobody could read the answer; links to the plan led nowhere, which most of them noted. The builders had no browser, so nobody looked at what they built; their work was compared with the expected places and read, and not merged.

### Finding the way

Six questions: a DOI for the PDF of a whole issue; one more setting that only journals have; which date an OAI record has, and what changes it; why a PDF is locked; one more reason against publishing, only for articles; why five clicks are counted once.

| | Start, `1608e42c6e` | Now |
|---|---|---|
| Files opened, three readers | 64, 62, 58 (mean 61) | 56, 56, 62 (mean 58) |
| Lines read | 7,542, 6,738, 5,911 (mean 6,730) | 5,211, 5,703, 5,803 (mean 5,572) |
| Searches | 48, 40, 48 | 39, 31, 35 |
| Minutes | 2.6, 2.6, 2.9 | 2.6, 2.5, 2.6 |
| "How easily did I find my way", of 10 | 9, 9, 9 | 9, 9, 9 |
| Wrong places | none, but not the same one for the reason against publishing | none |

The numbers of before (53 files in place of 43 for the tasks that the integrator counted) are about somebody who knows the code and opens only what is needed. Somebody who does not know it opens as many files as before, since the smaller ones answer sooner.

- **Better:** the reason against publishing is found by all in one method, `ArticlePublishingController::check()`. At the start one reader chose a listener and one could not decide, as OJS did both.
- **Better:** what gets a DOI is one list, `KindsOfJournals`. At the start the type stood in about twenty classes. In both states it was the question they were least sure of (7 of 10).

### Five features

| Feature, for | Core and what it shares | OJS | OMP | OPS | As expected |
|---|---|---|---|---|---|
| **Pin** an announcement, so that it stays on top. All three | the column, the order in `AnnouncementList`, request, resource, form in `lib/ui-library`; the sign in `views` of the default theme and in Eidos; the feed stays by date | – | – | – | both |
| **Out of print**, with the day. OMP | – | – | a field of `PressDefinition`, the form, `BookFiles`, `FormatDetails`; the sign in `views-omp` | – | both |
| **Accepted:** the date in what harvesters get. OJS and OMP | the rule, `Submission::acceptedAt()` | a line in its list of Dublin Core | the same | – | both |
| **Revisions:** remind authors who are late. OJS and OMP | the setting, the email, the task of the night, the form | – | – | a line: it does not have this email | both |
| **Embargo:** a galley opens on a day. OJS | a question: which files are held back for now | the field, the rule in `ReaderAccess`, the reason, and each way to the text | – | – | both, with a question that was not expected |

- **The guide decided, and it was found by itself.** All ten name `core-or-application.md` when asked what decided, nine of them first, and quote the sentence. All ten rate finding their way 8 of 10. PHPStan, linters and the tests that they chose pass for all; whole suites were not run, and three analysed only the application that they had written for.
- **Two who did not know of each other wrote the same code.** `Submission::acceptedAt()` has the same name and the same line in both, and both let PubMed and DataCite call it, which had the rule each for itself. `SendRevisionReminders` has the same name and place, and all that belongs to the reminder is in the same places of the core. In the embargo both made a class with an empty answer in `packages/core/src/Access` and bound their own in `TopicServiceProvider`.
- **The question of the embargo is right, and the expectation was wrong.** It said that OJS can do it alone. But authors get files through addresses of the core, as single files and as an archive, and there the withheld galley would have been open. "Access to files is always in the core, even if that costs a question" is what led both to it. `BorderTest` made them write the reason.
- **Where the two differ, it is about the feature and not about the place:** out of print is a field of the version for one and of the book for the other; one tells ONIX too; one adds the date of acceptance to the pages, and lets works that are online already be harvested again.
- **Smaller than it sounds:** pin 19 and 18 files besides tests and documents, out of print 15 each, accepted 11 and 5, revisions 18 and 15, embargo 31 and 28. The embargo is large because the text of an article leaves a journal in seven ways. They had to find each; [permissions.md](../refactor/permissions.md#every-way-to-the-text-of-an-article) lists them now.

**Tried once more by the reviewer**, who built two of the five from the documents and knew a short report of the others, but not this page. Out of print became a field of the publication format, with a line in `views-omp` and in ONIX: 6 files, all in OMP and its views. The
embargo became a field of `JournalDefinition` and a rule in `ReaderAccess`, at the same places as those of the two builders, but without a question of the core: authors were allowed to read what they wrote. So the question comes from what the
feature says about authors, not from the way in which the core is cut. The set of open articles for harvesters was forgotten, which the list in `permissions.md` would have prevented.

### Worse, or still confusing

- **There is much to read before one starts**, and it was not clear which documents are current. Said by nearly all. The table "I want to … → here", which all used, was in a report about the prototype: it is [using-the-core.md](../using-the-core.md) now.
- **Views of the themes are in two or five places** (`views`, `views-ojs`, `views-omp`, `views-ops`, Eidos), and the guide says that pages for readers belong to each application. For pages that all three show alike they are in the theme once; the table and the examples say so now.
- **A new email has to be entered in many places:** `Mailables`, two lists of templates, texts, the comparison with 3.6, and a test that counts them. Each forgotten one is found by a test. [services.md](../refactor/services.md) names the first three now.
- **Several words for one thing:** representation, galley and publication format; context and journal; the stage "review" and the files "peerReview". The words of the core have to be learned; [architecture.md](../refactor/architecture.md) says them.
- **`publisher_institution` is a field of the core and `publisher_url` one of OJS**, though they stand side by side on one page. Galleys of issues change without an event, those of articles with one. An issue gets its `last_modified` from Eloquent, other models from code.
- **`DoiList::itemsToDeposit()`** needs a column `published` that nothing asked for; [`DoiItems`](../../packages/core/src/Dois/DoiItems.php) says it now.
- **40 decisions named a class or method that has moved or changed its name**, although that is what they are for: whoever wants another answer goes there. They are corrected.
- **JATS says when an article was last accepted, PubMed and DataCite when it was first accepted.** No document says why. Both who built "accepted" found it and left it as it is.

### Leaving again

OMP left the core once more by the recipe, and then the review left the core in that copy. Both work, and the numbers are in [using-the-core.md](../using-the-core.md#leaving-the-core). New is one false alarm of PHPStan, also written there.

### The numbers of section 6 of the plan

| | |
|---|---|
| `apps/ojs/app` | 242 files, 14,662 lines, as after wave 9. With all of wave 11 merged 232 and 13,749, as the description of the API is in the core |
| `packages/core/src` | 1,390 files, 80,914 lines. With all of wave 11 merged 1,408 and 83,091: that description, and the tests of access that all three share |
| `ApplicationDefinition::current()` in the core | 74 times in 46 files; 59 when only a part of OMP and OPS was there |
| Methods of the definition | 16, of which 9 have to be answered |
| Words of single applications left in the core | 167, by `leftovers.php` |
| Questions of the core | 62: these 16, and 46 methods of 20 others, with their reasons in `questions.php` |

## After wave 9 (2026-12-28)

The wave was about texts and databases, and no task of before changed. `PoLoader`, which reads the messages, has 163 lines in place of 139, since it now compares the English texts of the directories. `app` has 242 files, with `PackageClasses`, which lets a release describe its API as completely as the repository; the core has 1,388. `leftovers.php` has 166 words as before, and there is no new question.

## After wave 8 (2026-12-28)

The wave was about plugins, themes and books. OJS changed in one place, the export of a review, which a press has as well. Counted by the integrator, who knows the code:

| Task, files / lines | `1608e42c6e` | Now |
|---|---|---|
| Change what a review says as XML | 1 / 157 | 1 / 125 |
| Change what the same file says about the journal | 1 / 399 | 1 / 61 |
| Change which guidelines a reviewer reads | 1 / 116 | 2 / 136 |

- **Not harder.** The export is in `packages/review-export`, beside `packages/galleys` a second package that only two applications have. [using-the-core.md](../using-the-core.md) names both. The part about the journal is written once more there, because that of `app/Jats` is of articles.
- Who writes a plugin has more help: a test needs one trait (`HasPublishedWork`), and the two examples stand beside the shared plugins.
- `app` has 241 files, the core 1,386. `leftovers.php` has 166 words as before. One new question, `ReviewGuidelines`, which OJS does not answer.

## After wave 7 (2026-12-28)

The wave was about OMP, OPS and old versions. In OJS it moved one thing, the plugin for native XML; the tasks of before did not change. Counted by the integrator, who knows the code:

| Task, files / lines | `1608e42c6e` | Now |
|---|---|---|
| Write and read one more thing that only an article has, such as its pages | 3 / 588 | 3 / 181 |
| Write and read one more thing that every work has | 3 / 588 | 3 / 479 |
| Write and read one more thing of an issue | 3 / 398 | 3 / 338 |
| Where does the preview of an article lead back to | 1 / 46 | 2 / 159 |

- **Not harder.** `src/Ojs` of the plugin reads from top to bottom, writer and reader have the same shape, and what is shared is called from there and calls nothing back except a closure for the version. Whoever adds a field has to know whether every work has it.
- Longer is only the way back from a preview: it was a line in each application, which forgot the authors in all three, and is `Page::workflow()` now.
- `app` has 244 files, the core 1,378. `leftovers.php` has 166 words as before, and there is no new question to the applications.

## Between waves 6 and 7 (2026-12-27)

What the applications are asked was taken apart where that reads easier (P45), and what stands in one place now was counted, too (P46, and the reports with P24). Counted after the merge, by the integrator, who knows the code. Tasks that are not in the table did not change.

| Task, files / lines | `1608e42c6e` | After wave 6 | Now |
|---|---|---|---|
| Give one more thing a DOI | 6 / 533 | 3 / 264 | 3 / 190 |
| Count one more kind of visit | 3 / 253 | 4 / 153 | 4 / 158 |
| Change what OAI says in Dublin Core | 2 / 347 | 3 / 360 | 3 / 344 |
| **Sum of the tasks of before** | 43 / 5586 | 53 / 5465 | 53 / 5367 |
| Ask the authors for the fee when an editor accepts | 4 / 270 | 4 / 271 | 3 / 220 |
| Which year the copyright gets | 2 / 85 | 2 / 85 | 2 / 81 |
| Let the search read one more file of an article | 1 / 98 | 1 / 66 | 1 / 36 |
| Why is this PDF locked | 3 / 468 | 3 / 469 | 3 / 456 |
| Why can this article not be published | 4 / 220 | 4 / 220 | 2 / 148 |
| Change what the report of articles says of an author | 2 / 262 | 2 / 263 | 2 / 274 |
| Change what the API says of a galley | 1 / 38 | 1 / 38 | 1 / 37 |
| Move something on the page of an article, default theme | | 5 / 315 | 1 / 148 |
| Who can post a preprint (OPS) | 2 / 140 | 3 / 220 | 2 / 223 |

**How a reader finds the way.** From the words of a task to the place, with the pages that the README names:

- **Better:** the reasons against publishing are read in one method from top to bottom, and the page of the default theme says itself what it shows. Before, both were put together from places that did not name each other. `KindsOfJournals` has a plain list where it had closures. Each question of the core has a sentence that says why it is asked, in `packages/core/tests/questions.php`.
- **Worse:** a third place to look. Galleys are neither in `app` nor in `packages/core/src`; [using-the-core.md](../using-the-core.md) says so now. Whoever gives a new thing a DOI and a URN writes it into two lists of `KindsOfJournals`, `of()` and `in()`. If one is forgotten, a test or an error says so.
- **Not tried:** fresh readers. P40 does it, with real features and the guide.

- **The files are still 23 % more than at the start, with fewer lines.** Nothing that P45 found takes one of them away without writing its work three times: ten tasks take one file more, and it is always the class of the core that does the work beside the one of the application that says what is special. Of the plugins, a task that needs both classes would need one if each application had a plugin of its own, but then what Crossref answers, the rules of a URN and the names of a citation would be there two or three times.
- Tried and left as it was: `IdentifiedKind` as plain code of each application (412 lines more), `UsageTables` with the SQL in the applications (five questions in place of three). In `PaymentKind` each of the four methods says a word about the same case, and an interface beside it would have two halves of one list. `packages/plugins/{crossref,urn,citation-styles,web-feed}` keep their parents: their children are a list or a line that binds a class, and only the feed of a journal changes what the parent does.
- A new way to get lost: the fee is a listener of `DecisionRecorded` and not a line in `RecordDecision` any more. `event:list` shows it.

## After wave 6 (2026-12-27)

The tasks of before did not change. Six new ones for what wave 6 moved, counted by the integrator, who knows the code:

| Task, files / lines | `1608e42c6e` | Now |
|---|---|---|
| What happens when a subscription is paid | 2 / 117 | 2 / 122 |
| Add something to the entry of a feed | 1 / 134 | 1 / 127 |
| Change what BibTeX says of an article | 2 / 229 | 2 / 159 |
| Add something to what Crossref gets of an article | 1 / 276 | 2 / 319 |
| Give one more kind of thing a URN | 1 / 68 | 2 / 113 |
| Why does the upgrade name this plugin | 1 / 107 | 2 / 130 |
| **Sum of all, with those of before** | 43 / 5586 | 53 / 5465 |

- **23 % more files, over the limit of 10 %, and still fewer lines.** No task takes more than one file more. Those of wave 6 that got longer have a parent in `packages/plugins/{name}/src` and a class in `src/Ojs`. Nothing was taken back here: P45 decides about it for all topics together.
- `app` has 253 files with 15,200 lines (475 and 31,200 at the start), the core 1,369. `leftovers.php` has 166 words (159), as the names in the old configuration are stored values.
- `PaymentKind` is the first question with four methods.

## After wave 5 (2026-12-27)

The same twelve tasks, and five for what wave 5 moved to the core. Tasks that are not in the table have the numbers of wave 3.

| Task, files / lines | `1608e42c6e` | After wave 3 | Now |
|---|---|---|---|
| Add a setting that is stored and saved | 2 / 353 | 2 / 321 | 2 / 331 |
| Change what OAI says in Dublin Core | 2 / 347 | 3 / 408 | 3 / 360 |
| Change what the title report of COUNTER says of the journal | 1 / 351 | 1 / 121 | 1 / 122 |
| Why is this PDF locked | 3 / 468 | 3 / 468 | 3 / 469 |
| **Sum of the twelve** | 29 / 3601 | 33 / 3611 | 33 / 3575 |
| Change the date that OAI gives | 1 / 202 | | 1 / 102 |
| Add a page to the sitemap | 1 / 178 | | 1 / 31 |
| Add a tag for Google Scholar | 1 / 184 | | 2 / 209 |
| Take something out of a full text in HTML | 1 / 156 | | 2 / 225 |
| Change what the page of the search shows | 2 / 334 | | 3 / 353 |
| **Sum of all** | 35 / 4655 | | 42 / 4495 |

- **No task takes more than one file more, and there are fewer lines than at the start.** The files are 20 % more with the new tasks, over the limit of 10 % if one counts only them. Three of the five have a class of the core for the common part and one of OJS beside it. These are no questions that could be taken back: without the class of the core its lines would be there three times.
- Whoever changes what Dublin Core says need not open `DublinCoreFormat`, which only writes the XML. With it the task has 4 files and 422 lines.
- `ApplicationDefinition` has 21 methods as before, `leftovers.php` 159 words (172 after wave 3), `ApplicationDefinition::current()` is used 71 times (70), twelve of them in the shared tests. `app` has 282 files with 17,800 lines.
- Eight questions are bound in a server, seven in a journal and a press. None has the same answer in all three. `SitemapSource` has one method.
- New to know: a page of the default theme is in `views-ojs` or in `views`, which it asks in this order; that of Eidos is in another package.
- The twelve tasks were counted by somebody who knows the code. The blind trial was not repeated after this wave; P40 does it.

## After wave 3 (2026-12-26)

| Task, files / lines | `1608e42c6e` | Now |
|---|---|---|
| Give one more thing a DOI | 6 / 533 | 3 / 264 |
| Add a symbol to the patterns | 3 / 122 | 4 / 246 |
| Where does the DOI of an article lead | 1 / 64 | 2 / 470 |
| Why was a DOI not deposited at night | 3 / 279 | 4 / 328 |
| Count one more kind of visit | 3 / 253 | 4 / 153 |
| Change what the title report of COUNTER says of the journal | 1 / 351 | 1 / 121 |
| Where does a number in the editorial statistics come from | 2 / 411 | 2 / 432 |
| Add a setting that is stored and saved | 2 / 353 | 2 / 321 |
| Give a setting a rule of its own | 1 / 241 | 2 / 291 |
| Change what OAI says in Dublin Core | 2 / 347 | 3 / 408 |
| Why is this PDF locked | 3 / 468 | 3 / 468 |
| Choose issues when files are exported | 2 / 179 | 3 / 109 |
| **Sum** | 29 / 3601 | 33 / 3611 |

- **No task takes more than one file more, and the lines are the same.** The files are 14 % more, which is over the limit if one counts only them. They are short ones: the answer of the application beside the class of the core.
- Shorter are the tasks where an application says what it has (DOIs, visits, reports). Longer are those where the core does the work and asks (address of a DOI, the task of the night).
- `ApplicationDefinition` has 21 methods as before, `leftovers.php` 172 words as before, `ApplicationDefinition::current()` is used 70 times (59 at first), twelve of them in the shared tests.
- No question has the same answer in all three applications, so none was taken back.
- The letters of a pattern for DOIs are in two places, `KindsOf…::symbols()` and `SettingsOf…::rules()`. Who adds one has to know both.

### The blind trial

Six fresh readers, two for each state, did the same six tasks (one more kind of DOI, a new setting, the date in OAI, a locked PDF, a rule before publishing, a view counted twice). They did not know that there were other states, nor which one they had. Sums of the six tasks, both readers:

| | Branch `refactor` | `1608e42c6e` | After wave 3 |
|---|---|---|---|
| Score for finding one's way, 1 to 10 | 8, 8 | 8, 8 | 8, 8 |
| Files opened | 129, 135 | 144, 130 | 146, 145 |
| Lines read | 8,700, 8,850 | 11,400, 10,200 | 10,050, 10,250 |
| Places looked at in vain | 16, 12 | 21, 12 | 19, 17 |

- Against `refactor` OJS costs about 10 % more files and 16 % more lines; against the start of this project it did not get harder. The numbers are estimates of the readers, and two for each state are few.
- What cost time now: two trees with the same folders, `app` and `packages/core/src`; which listeners hang on an event; `PublishArticle` in one and `PublishingCheck` in the other.
- What cost time in all three: kinds of DOIs named as text in several places; `Issue::UPDATED_AT` moves the OAI date of all its articles and nothing says so; three words for a view.
