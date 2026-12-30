# From API v1 to v2: Open Preprint Systems

The [table](README.md) is that of a journal and holds for a server, too, with `/api/v2/servers/{server}/` in place of `/api/v2/journals/{journal}/`. Here
is what is different. The names in braces are explained there. `php artisan ops:api:document openapi.json` writes the full description, and `OldAddressesTest` checks both tables
in OPS.

## Only on a server

| Old | New | |
|---|---|---|
| `PUT submissions/{submissionId}/publications/{publicationId}/relate` | `PUT {p}/relation` | `relationStatus` is a word, `vorDoi` for `published` |

## Not there

The rows of the common table whose new address begins with one of these are only for journals, or for journals and presses:

| | |
|---|---|
| `issues`, `dois/issues`, `statistics/issues` | a server has sections and categories |
| `{s}/publicationFee`, `fees` | a server has no payments |
| `{p}/jats`, `{p}/bodyText` | JATS is for articles |
| `{r}`, `{a}`, `{s}/reviewerCandidates`, `{s}/reviewerSuggestions`, `me/reviewAssignments`, `reviewerRecommendations`, `publicReviews` | nobody reviews on a server |
