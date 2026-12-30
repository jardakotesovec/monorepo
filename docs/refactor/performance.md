# Performance

Measured on 2026-12-30 with a journal, a press and a server that began with 3.3 and were upgraded. Each has 30 000
submissions (20 000 published, over ten years), 55 000 to 60 000 accounts, 450 000 to 900 000 log entries, 2 million
rows of usage and, for the press, 125 000 chapters. Milliseconds are the median of several requests without a cache of
pages, on a laptop with other work on all cores: the same page can need half as much again in the next run. They compare
applications and versions of a query, they do not promise anything about a server. The numbers behind the slash are
queries.

| PostgreSQL | OJS | OMP | OPS |
|---|---|---|---|
| Home page | 231 / 35 | 89 / 12 | 151 / 34 |
| Issue with 40 articles; catalog; latest preprints | 162 / 34 | 230 / 28 | 197 / 36 |
| Page 200 of the catalog, of the preprints | | 191 / 28 | 202 / 36 |
| Article, book, preprint | 139 / 50 | 102 / 45 | 147 / 43 |
| Category with 2 000 works | 243 / 35 | 205 / 30 | |
| Search for a word that a tenth of the works has | 389 / 40 | 385 / 31 | 352 / 45 |
| OAI-PMH, a page of records | 548 / 48 | 544 / 47 | 329 / 41 |
| List of submissions, first page and page 200 | 148, 139 / 37 | 190, 213 / 31 | 119, 115 / 23 |
| List of submissions, search in all texts | 702 / 31 | 835 / 29 | 741 / 23 |
| Numbers beside the views | 156 / 5 | 137 / 5 | 40 / 5 |
| One submission | 50 / 28 | 44 / 24 | 51 / 23 |
| Window for publishing | 67 / 37 | 62 / 39 | 47 / 27 |
| Choosing a reviewer, with search | 104, 513 / 30 | 118, 493 / 30 | |
| Accounts by name, with search | 496, 821 / 12 | 417, 1 007 / 12 | 385, 555 / 12 |
| DOIs, all and those that are missing | 163, 215 / 22 | 175, 398 / 24 | 117, 164 / 21 |
| Usage of works, a month and all years | 222, 545 / 19 | 184, 538 / 19 | 143, 530 / 19 |
| Editorial statistics | 668 / 7 | 749 / 7 | 679 / 7 |

The catalog lists all 20 000 books and OPS all preprints, while a page of OJS lists one issue. The search without words
is the page of OJS that lists as much: 150 to 170 ms.

MySQL needs about the same for pages, one submission and lists without a search. These differ:

| MySQL | OJS | OMP | OPS |
|---|---|---|---|
| Search for a word that a tenth of the works has | 157 | 185 | 284 |
| List of submissions, search in all texts | 1 073 | 1 565 | 1 085 |
| Accounts by name, with search | 2 100, 2 132 | 2 040, 2 690 | 1 085, 1 466 |
| DOIs that are missing | 212 | 998 | 213 |
| Usage of works, a month and all years | 329, 2 332 | 281, 2 271 | 468, 2 847 |
| Usage by city, all years | 2 945 | 2 124 | 2 036 |

The default theme beside Eidos, with the journal above: pages are as fast or some milliseconds faster, and the number of
queries is the same but for two pages. An issue needs one more (31, not 30), because the default theme shows the kind of
each full text, which stands in `files`. The search without words lists everything, as in 3.6 (37 queries, 150 ms), where
Eidos shows an empty form (14 queries, 95 ms).

Tables of everything are written row by row, so their time grows with their length and their memory does not:

| What | Time | Memory |
|---|---|---|
| COUNTER, all works by month for a year, 80 MB | 14 to 19 s | 60 to 75 MB |
| Accounts, 40 000 with a role | 20 s | 50 MB |
| Reviews | 21 s | 56 MB |
| Articles with their authors and decisions, 48 MB | 53 s | 64 MB |
| Usage of 20 000 works | 16 to 23 s | up to 157 MB |

A book with chapters and files, imported as native XML on PostgreSQL:

| What | Before | Now |
|---|---|---|
| 5 000 chapters that name the same file | 204 s | 10 s |
| 1 000 chapters, each with its file | 21 s | 11 s |
| 2 000 chapters, each with its file | out of locks | 23 s |

The upgrade of a press with 30 000 books takes 11 minutes in the tools of 3.6 and under 10 seconds in the migrations of
this version. `SettingsRepair` takes 2 s when nothing is wrong and 28 s for 60 000 settings that are.

## What was changed because of it

- Searching people reads each table once instead of each person (`SearchesPeople`): 1.8 s before on PostgreSQL.
- Usage is added up before the works are chosen (`PublicationStatistics::ofWorks()`), and two indexes hold all
  columns that statistics need: 13.5 s before on MySQL for all years, 0.5 s for a month.
- The search for readers asks for distinct ids (`DatabaseEngine::found()`). Without that PostgreSQL made words of the text
  of one work after the other: 4.8 s before for a common word, 0.1 s now.
- Whether a version is the current one and whose it is are one condition (`Works::online()`). The catalog, the latest
  preprints and the sitemap ask for all works with it, and as two conditions it took twice as long.
- The report for libraries reads some works at a time while it is written (`CounterNumbers::inPortions()`). One of 20 000
  works did not fit into 256 MB before.
- Long tables and reports are written to their end (`Csv`, `CounterController`). After `max_execution_time`, 30 seconds in
  most installations, PHP would stop, and the client would have a part of it that does not look broken.
- PostgreSQL gives the locks of an inner transaction back when it ends, also when it is rolled back (`ReleaseSavepoint`).
  Before, a long import kept one for each of them and failed in the end.
- An import saves a file once, however many chapters name it, and an export looks for the files of a chapter once.
- The window for publishing a book asks once for each kind of item which identifiers it can have: for 5 000 chapters
  2.4 s before, 0.5 s now.

## Known limits

- MySQL sorts accounts by name in one or two seconds for 60 000 of them. The name is a setting in a chosen language, so no
  index has it in order.
- Lists search inside of words, which no index supports. The time grows with the number of submissions.
- A book can miss the DOI of a chapter or a file, too, so the list of those that are missing looks at more than that of a
  journal. MySQL needs a second for 30 000 books.
- Editorial statistics read all submissions of a context: 100 MB for 30 000 of them.
- The list of the chapters of a book has no pages: 2.6 s for 5 000 chapters.

## Measuring again

In the directory of the application, with its name for `ojs`, the tools of 3.6 from `upgrade-tools.sh` and about 8 GB of free disk:

```sh
KEEP=1 OLD="grow 30000 300000" DB_DATABASE=large_ojs sh ../../packages/core/tests/upgrade/run.sh {dump of 3.3} {tools}
DB_DATABASE={the database that it names} php ../../packages/core/tests/performance/fill.php
DB_DATABASE={the same} php ../../packages/core/tests/performance/measure.php 5
```

`fill.php` publishes most of what was grown and adds issues, categories, DOIs and usage. `measure.php` prints queries and
times of the addresses above and each statement that takes more than 100 ms. Both also work with MySQL.

## Rules

- A list has the same number of queries for one row and for a hundred. Tests of lists count them.
- What is loaded is handed on: `setRelation()` first, then `loadMissing()` for the rest.
- Questions about several people are answered by a scope, such as `inRole()` or `deciders()`. `accessTo()` in a loop asks
  the database for each of them, and nothing outside of a test that counts queries notices it.
- Every request pays for what all of them load. Load there only what most of them need, as `UserProvider` does.
- Conditions on several tables joined by "or" are written as sets of ids, not with `whereHas()`.
- A table or a file of everything is read while it is written, some hundred rows at a time.
- Try a new list on both databases with many rows. MySQL chooses other plans.
