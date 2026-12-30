# From API v1 to v2: Open Monograph Press

The [table](README.md) is that of a journal and holds for a press, too, with `/api/v2/presses/{press}/` in place of `/api/v2/journals/{journal}/`. Here
is what is different. The names in braces are explained there. `php artisan omp:api:document openapi.json` writes the full description, and `OldAddressesTest` checks both tables
in OMP.

## Only in a press

| Old | New | |
|---|---|---|
| `POST _submissions/saveDisplayFlags` | `PATCH catalog/{submission}` | `isFeatured`, `isNewRelease`, for the catalog, a series or a category |
| `POST _submissions/saveFeaturedOrder` | `PUT catalog/order` | `submissionIds` in their order |
| `PUT _submissions/addToCatalog` | `POST {p}/publish` | one book at a time |
| `PUT _dois/chapters/{chapterId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT _dois/publicationFormats/{publicationFormatId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT _dois/submissionFiles/{submissionFileId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `GET stats/sushi/reports/tr_b3` | `GET sushi/reports/{reportType}` |  |
| `GET sections` | `GET sections` | the series |

What had no API in 3.6, only pages with grids:

| | New | |
|---|---|---|
| The catalog | `GET catalog` | with `search`, `isFeatured` |
| Kind of the book | `PATCH {s}/book` |  |
| Chapters | `GET {p}/chapters` | also `POST`; `GET`, `PATCH`, `DELETE {p}/chapters/{chapter}`; `PUT {p}/chapters/order` |
| Publication formats | `GET {p}/publicationFormats` | in the same way |
| Price of a file, or free | `PUT {p}/publicationFormats/{publicationFormat}/files/{file}/terms` |  |
| ONIX data of a format | `GET {p}/publicationFormats/{publicationFormat}/product` | its lists: `POST {p}/publicationFormats/{publicationFormat}/product/{part}` |
| Representatives | `GET {s}/representatives` |  |
| Code lists of ONIX | `GET codeLists` | for everybody |

## Not there

The rows of the common table whose new address begins with one of these are only for journals:

| | |
|---|---|
| `issues`, `dois/issues`, `statistics/issues` | a press has series and a catalog |
| `{s}/publicationFee`, `fees` | authors pay nothing. What a file costs is in its `terms` |
| `{p}/jats`, `{p}/bodyText` | JATS is for articles |
