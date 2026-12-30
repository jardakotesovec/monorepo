# API changes: journal content

`…` is `/api/v2/journals/{journal}`. Lists take `page` and `perPage`. Every
object says in `can` what the user may do with it.

## Issues

| Old | New |
|---|---|
| `GET issues`, `issues/{id}`, grids of future and back issues | `GET …/issues?isPublished=&search=&volume=&number=&year=`, `GET …/issues/{issue}` |
| `GET issues/current` | `GET …/issues`: the one with `isCurrent` |
| Issue form | `POST …/issues`, `PATCH`, `DELETE …/issues/{issue}` |
| Publish, unpublish, "current issue" | `POST …/issues/{issue}/publish` `{"makeCurrent", "notifyReaders"}`, `/unpublish`, `/makeCurrent` |
| Order of back issues | `PUT …/issues/order` `{"issueIds"}`, `DELETE …/issues/order` |
| Table of contents | `GET …/issues/{issue}/contents`, `PUT` `{"sections": [{"sectionId", "submissionIds"}]}`, `DELETE …/contents/sectionOrder` |
| Access of an article, remove an article | `PATCH`, `DELETE …/issues/{issue}/articles/{submission}` |
| Issue galleys | `GET`, `POST …/issues/{issue}/galleys`, `GET`, `PATCH`, `DELETE …/galleys/{galley}`, `GET …/galleys/{galley}/content`, `PUT …/galleys/order` `{"galleyIds"}` |

An issue also has what its forms depend on: `languages` (for its galleys), `requirements` (`publisherId`, `galleyPublisherId`,
`identifiers`: whether the journal keeps them) and `can.setAccess` (only in a journal with subscriptions).

## Sections, categories, contributor roles, institutions

| Old | New |
|---|---|
| Section grid | `…/sections` (`GET`, `POST`), `…/sections/{section}` (`GET`, `PATCH`, `DELETE`), `PUT …/sections/order` |
| `categories/*` | `…/categories`, `…/categories/{category}`, now with `image` and `editors` |
| `categories/assignableEditors` and the list in the section form | `GET …/assignableEditors` |
| `contributorRoles/*`, `PUT` | `…/contributorRoles`, `PATCH …/contributorRoles/{contributorRole}`. `type` cannot change |
| `institutions/*`, `PUT` | `…/institutions?search=`, `PATCH …/institutions/{institution}`. `ipRanges` is a list. For managers and subscription managers (`manageInstitutions`) |

## Website

For a journal as written, for the site below `/api/v2/site/` (site administrators, with a confirmed password).

| Old | New |
|---|---|
| `announcements/*`, `PUT`, `sendEmail` | `…/announcements?search=&typeIds[]=&isActive=`, `PATCH …/announcements/{announcement}`, `notifyReaders` |
| Grid of announcement types | `…/announcementTypes` |
| `highlights/*`, `PUT highlights/order` | `…/highlights`, `PUT …/highlights/order` `{"highlightIds"}` |
| Grid of menus | `…/navigationMenus`, with `items: [{"itemId", "children": [{"itemId"}]}]` |
| Grid of menu items | `…/navigationMenuItems`, `GET …/navigationMenuItems/types`. The types of issues, archives and subscriptions keep the names of the database, `NMI_TYPE_ARCHIVES` |
| Grid of plugins, to enable and disable | `GET …/plugins`, `PATCH …/plugins/{name}` `{"isEnabled"}` |
| Settings form of a plugin | `GET`, `PATCH …/plugins/{name}/settings`: `values`, and `fields` that describe a form |
| Countries in forms | `GET …/countries` (journal only) |
| Languages in "Add languages" | `GET …/languages/available` (journal only). In the list of languages, `isOfferedForSubmissions` marks those that were added |

Images are sent as `{"uploadId", "altText"}` after `POST …/uploads`, and removed with `null`.

## Readers

These answer without signing in.

| Old | New |
|---|---|
| Page `about/editorialMasthead`, `about/editorialHistory` | also `GET …/masthead`, `GET …/masthead/history` |
| `GET peerReviews/open/submissions/{id}`, `/{id}/summary` | `GET …/publicReviews/{submission}`: `rounds` with the reviews that the editors made public, `recommendations` counted, `isComplete`. |
| `GET comments/public` | `GET …/publicComments?submissionId=` or `?publicationIds[]=` |

## Comments

| Old | New |
|---|---|
| `POST comments` `{"submissionId", "commentText"}` | `POST …/comments` `{"submissionId", "text"}` |
| `POST comments/{id}/reports` | the same, `{"note"}`. Answers 204 |
| `DELETE comments/{id}` | the same, for its author and moderators |
| `GET comments`, `comments/{id}` | `GET …/comments?isApproved=&isReported=&userIds[]=&publicationIds[]=`, `GET …/comments/{comment}` |
| `PUT comments/{id}/setApproval` | `POST …/comments/{comment}/approve`, `/hide` |
| `comments/{id}/reports`, `reports/{reportId}` | `GET`, `DELETE …/comments/{comment}/reports`, `DELETE …/reports/{report}`. `user` has `name`, `affiliation`, `orcid` and `isOrcidVerified` |
