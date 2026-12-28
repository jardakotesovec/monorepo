# Performance

Measured on 2026-12-23 with one journal of 30 000 submissions (12 000 published), 60 000 accounts, 240 issues, 48 000
review assignments, 500 000 log entries, 200 000 notifications and 2 million rows of usage. Times are the median of four
requests in one PHP process on a busy laptop, without a cache of pages. They compare versions of a query, they do not
promise anything about a server.

| What | PostgreSQL | MySQL |
|---|---|---|
| Home page, issue, article, archive | 26 to 91 ms | 20 to 91 ms |
| Public search | 208 ms | 126 ms |
| OAI-PMH, a page of records | 310 ms | 189 ms |
| List of submissions, first page and page 200 | 87, 109 ms | 85, 360 ms |
| List of submissions, search in all texts | 495 ms | 1.4 s |
| Numbers beside the views | 103 ms | 368 ms |
| One submission with its workflow | 17 ms | under 36 ms |
| Choosing a reviewer, with search | 61, 275 ms | 832, 417 ms |
| Accounts by name, with search | 338, 291 ms | 1.1, 1.3 s |
| Usage of articles, a month | 56 ms | 158 ms |
| Usage of articles, all years | 377 ms | 2.0 s |

## What was changed because of it

- Searching people reads each table once instead of each person (`SearchesPeople`): 1.8 s before on PostgreSQL.
- Usage is added up before the articles are chosen (`PublicationStatistics::ofArticles()`), and two indexes hold all
  columns that statistics need: 13.5 s before on MySQL for all years, 0.5 s for a month.

## Known limits

- MySQL sorts accounts by name in about a second for 60 000 of them. The name is a setting in a chosen language, so no
  index has it in order.
- Lists search inside of words, which no index supports. The time grows with the number of submissions.

## Rules

- A list has the same number of queries for one row and for a hundred. Tests of lists count them.
- What is loaded is handed on: `setRelation()` first, then `loadMissing()` for the rest.
- Questions about several people are answered by a scope, such as `inRole()` or `deciders()`. `accessTo()` in a loop asks
  the database for each of them, and nothing outside of a test that counts queries notices it.
- Every request pays for what all of them load. Load there only what most of them need, as `UserProvider` does.
- Conditions on several tables joined by "or" are written as sets of ids, not with `whereHas()`.
- Try a new list on both databases with many rows. MySQL chooses other plans.
