# API changes: DOIs, payments, statistics, search, OAI-PMH

`…` is `/api/v2/journals/{journal}`.

## DOIs

| Old | New |
|---|---|
| Page `dois`, `GET _submissions`, `GET issues` for its lists | `GET …/dois` (settings, problems and what is possible), `GET …/dois/submissions?filter=needsDoi`, `GET …/dois/issues`. Submissions that are not accepted yet and have no DOI are listed with `filter=notAccepted` only. `filter=published` and `filter=unpublished` ask what is online |
| `POST dois/submissions/assignDois`, `POST dois/issues/assignDois` | `POST …/dois/assign` `{"submissionIds", "issueIds"}` |
| `PUT dois/{submissions\|issues}/deposit`, `markRegistered`, `markUnregistered`, `markStale` | `POST …/dois/deposit`, `markRegistered`, `markUnregistered`, `markStale`, with the same body |
| `PUT dois/{submissions\|issues}/export`, `GET dois/exports/{fileId}` | `POST …/dois/export`: answers with the file |
| `PUT dois/depositAll` | `POST …/dois/depositAll` |
| `POST dois`, `PUT dois/{id}`, `DELETE dois/{id}`, `PUT _dois/publications/{id}`, `PUT _dois/peerReviews/{id}` | `PUT …/dois/{publication\|representation\|issue\|peerReview}/{id}` `{"doi": "10.1234/x"}`; `null` removes it |

## Other identifiers, e.g. URNs

`{kind}` is `publication`, `galley`, `file` or `issue`.

| Old | New |
|---|---|
| Settings and form fields of the plugins for identifiers | `GET …/identifiers`: which there are and for what. `GET …/identifiers/{kind}/{id}`: what it has, else what it could get or why it cannot, and how one has to begin that is typed in (`requirement`) |
| Suffix and "assign" in the form of an article, galley or issue | `POST …/identifiers/{kind}/{id}/{name}/assign`, or `PUT …/identifiers/{kind}/{id}/{name}` `{"value"}`; `null` removes it |
| "Add check number" | `POST …/identifiers/{name}/complete` `{"value"}` |
| "Reassign URNs", "Clear Issue Objects URNs" | `DELETE …/identifiers/{name}`, `DELETE …/identifiers/{name}/articlesOf/{issue}` |

## Payments and subscriptions

| Old | New |
|---|---|
| Page `payments`, grid of subscription types | `…/subscriptionTypes`, `PUT …/subscriptionTypes/order`. The currencies to choose from are in `GET …/currencies` |
| Grids of subscriptions | `…/subscriptions?isInstitutional=true\|false`, `POST …/subscriptions/{id}/renew`. Choose the person with `GET …/possibleSubscribers?search=` |
| Forms of policies and fees, `PUT _payments` | `GET`, `PATCH …/subscriptionPolicies`, `GET`, `PATCH …/fees` |
| `PUT _submissions/{id}/payment` | `GET`, `PUT …/submissions/{id}/publicationFee`, `POST …/publicationFee/request` |
| `about/subscriptions` | `GET …/subscriptionOffer`, without signing in |
| `user/subscriptions`, `user/purchaseSubscription`, `payRenewSubscription` | `GET`, `POST …/me/subscriptions`, `POST …/me/subscriptions/{id}/payment` |
| Report plugin "subscriptions" | `GET …/statistics/reports/subscriptions`, from the plugin `subscriptions-report` |

## Statistics

All with `?startDate=&endDate=`, and with `Accept: text/csv` as a file, except users. A file begins with what was asked for.

| Old | New |
|---|---|
| `GET stats/publications`, `/timeline`, `/files`, `/countries`, `/regions`, `/cities` | `GET …/statistics/publications`, and the same after it. `meta.places` tells whether countries, regions or cities can be asked for |
| `timelineType=files`, `galleyViews` | `type=file`, `views.files`, in all applications. Issues keep `galley` and `galleys` |
| `GET stats/publications/{id}`, `/{id}/timeline` | the same lists with `?submissionIds[]={id}` |
| `GET stats/issues`, `/timeline`, `/{id}`, `/{id}/timeline` | `GET …/statistics/issues`, `/timeline`, `?issueIds[]={id}` |
| `GET stats/contexts/timeline`, `/{id}/timeline` | `GET …/statistics/context/timeline`. The sum is at `GET …/statistics/context` |
| `GET stats/contexts`, `/{id}` | `GET /api/v2/site/statistics`, for site administrators |
| `GET stats/editorial`, `/averages` | `GET …/statistics/editorial`, both in one. `partOf` is the row to which another one belongs |
| `GET stats/users` | `GET …/statistics/users` |
| Page `stats/counterR5` | `GET …/statistics/counter`: the days, reports, parameters and institutions that `…/sushi/reports/{type}` can be asked for. It needs `viewCounterReports` while the journal or the site keeps the reports |
| `GET stats/sushi/*` | `GET …/sushi/*`. The old addresses are redirected with `308` |

## Search

| Old | New |
|---|---|
| Page `search` of a journal | `GET …/search`, without signing in |
| Page `search` of the site | `GET /api/v2/search` |

Conditions: `query`, `title`, `abstract`, `body`, `author`, `sectionIds[]`, `categoryIds[]`, `keywords[]`, `subjects[]`,
`funders[]`, `reviewers[]`, `publishedFrom`, `publishedUntil`, `sort` (`relevance`, `publicationDate`, `title`, with `-` the other way
round), `page`, `perPage`. Every result says in `access` whether this reader can open the galleys, and what they cost.

`php tools/rebuildSearchIndex.php` is `php artisan ojs:search:rebuild {journal?}`.

## OAI-PMH

The addresses stay: `/{journal}/oai` and `/index/oai`. Resumption tokens from before the upgrade do not work any more.
Harvesters then start their list again.

## Configuration

| `config.inc.php` | `.env` |
|---|---|
| `[search] index[application/pdf] = "pdftotext …"` | `SEARCH_EXTRACTORS='{"application/pdf": ["pdftotext", "-enc", "UTF-8", "-nopgbrk", "%s", "-"]}'` |
| `[oai] oai`, `repository_id`, `oai_max_records` | `OAI_ENABLED`, `OAI_REPOSITORY_ID`, `OAI_MAX_RECORDS` |
