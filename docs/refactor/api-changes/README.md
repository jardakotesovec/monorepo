# From API v1 to v2

Every address of the old API (`/{journal}/api/v1/…`) with its counterpart. The other files here say what changed in the
data, and what replaces the pages and grids that never had an API: [accounts](accounts.md), [business](business.md),
[content](content.md), [files](files.md), [install](install.md), [log](log.md), [mail](mail.md),
[publications](publications.md), [review](review.md), [workflow](workflow.md).

This is the table of a journal. It holds for a press and a server as well, with `presses` and `servers` in place of `journals`; what they
have besides, and what they do not have, is in [omp](omp.md) and [ops](ops.md).

New addresses start with `/api/v2/journals/{journal}/` if they are not written in full. For short:

- `{s}` is `submissions/{submission}`
- `{p}` is `{s}/publications/{publication}`
- `{r}` is `{s}/reviewAssignments/{reviewAssignment}`
- `{a}` is `{s}/reviewRounds/{reviewRound}/authorResponse`

What is the same everywhere:

- The answer is in `data`, the numbers of pages in `meta`. Lists take `page` and `perPage`.
- `PATCH` changes what is sent and leaves the rest. `PUT` replaces.
- Something that happens is a `POST` to a verb, like `publish`.
- Values that are one of a few are words, not numbers.
- A script signs in with a token, in the header `Authorization: Bearer …`.

- Lists of journals, presses or servers are in the order in which administrators have put them, and what changes that order takes `contextIds`.
- `GET me` says in `site.stages` which stages the application has: a server has only the last one.

`php artisan ojs:api:document openapi.json` writes the full description as OpenAPI, `omp:` and `ops:` for the others.
`packages/core/tests/OldAddressesTest.php` checks that each new address in these tables exists.

## Submissions

| Old | New | |
|---|---|---|
| `GET _submissions` | `GET submissions` |  |
| `GET _submissions/assigned` | `GET submissions` | `view=assigned` |
| `GET _submissions/reviews` | `GET submissions` | `view=` one of the views of reviews |
| `GET _submissions/viewsCount` | `GET submissionViews` |  |
| `GET _submissions/reviewerAssignments` | `GET me/reviewAssignments` |  |
| `DELETE _submissions` | `DELETE submissions` |  |
| `DELETE _submissions/{submissionId}` | `DELETE {s}` |  |
| `PUT _submissions/{submissionId}/payment` | `PUT {s}/publicationFee` |  |
| `GET submissions` | `GET submissions` | for authors `GET me/submissions` |
| `POST submissions` | `POST submissions` |  |
| `GET submissions/{submissionId}` | `GET {s}` |  |
| `PUT submissions/{submissionId}` | `PATCH {s}` |  |
| `DELETE submissions/{submissionId}` | `DELETE {s}` |  |
| `PUT submissions/{submissionId}/saveForLater` | `POST {s}/saveForLater` |  |
| `PUT submissions/{submissionId}/submit` | `POST {s}/submit` |  |
| `GET submissions/{submissionId}/participants` | `GET {s}/participants` |  |
| `GET submissions/{submissionId}/participants/{stageId}` | `GET {s}/participants` | each has its `stages` |
| `GET submissions/{submissionId}/decisions` | `GET {s}/decisions` |  |
| `POST submissions/{submissionId}/decisions` | `POST {s}/decisions` |  |
| `POST submissions/{submissionId}/returnToDone` | `POST {s}/decisions` | `{"decision": "returnToDone"}` |
| `GET emails/authorEmails` | `GET {s}/letters` |  |
| `GET emails/{emailId}` | `GET {s}/letters` | the texts are in the list; editors: `GET {s}/activity/emails/{email}` |

## Versions

| Old | New | |
|---|---|---|
| `GET submissions/{submissionId}/publications` | `GET {s}` | `publications` |
| `POST submissions/{submissionId}/publications` | none | a new version is always made from an earlier one |
| `GET submissions/{submissionId}/nextAvailableVersion` | `GET {s}/nextVersions` |  |
| `GET submissions/{submissionId}/publications/{publicationId}` | `GET {p}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}` | `PATCH {p}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}` | `DELETE {p}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/changeLocale` | `PUT {s}/language` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/version` | `POST {p}/versions` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/version` | `PUT {p}/version` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/publish` | `POST {p}/publish` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/unpublish` | `POST {p}/unpublish` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/issueAssignmentStatus` | `GET {p}/publishing` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/issue` | `GET {p}` | forms are made in the browser, from `requirements` and `languages` |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/submissionPayment` | `GET {s}/publicationFee` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/metadata` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/dataAvailability` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/fundingStatement` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/titleAbstract` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/changeLanguageMetadata` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/identifier` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/_components/permissionDisclosure` | `GET {p}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/contributors` | `GET {p}/contributors` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/contributors` | `POST {p}/contributors` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/contributors/saveOrder` | `PUT {p}/contributors/order` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/contributors/{contributorId}` | `GET {p}/contributors/{contributor}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/contributors/{contributorId}` | `PATCH {p}/contributors/{contributor}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/contributors/{contributorId}` | `DELETE {p}/contributors/{contributor}` |  |
| `POST orcid/requestAuthorVerification/{authorId}` | `POST {p}/contributors/{contributor}/orcid/request` |  |
| `POST orcid/deleteForAuthor/{authorId}` | `DELETE {p}/contributors/{contributor}/orcid` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/citations` | `GET {p}/citations` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/citations/{citationId}` | `GET {p}/citations/{citation}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/citations/{citationId}` | `PATCH {p}/citations/{citation}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/citations/{citationId}` | `DELETE {p}/citations/{citation}` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/citations/{citationId}/reprocessCitation` | `POST {p}/citations/{citation}/reprocess` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/citations/importAdditionalCitations` | `POST {p}/citations` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/citations/deleteCitationsByPublicationId` | `PUT {p}/citations` | `{"text": null}` |
| `POST submissions/{submissionId}/publications/{publicationId}/citations/reprocessCitationsByPublicationId` | `POST {p}/citations/reprocess` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/dataCitations` | `GET {p}/dataCitations` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/dataCitations` | `POST {p}/dataCitations` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/dataCitations/order` | `PUT {p}/dataCitations/order` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/dataCitations/{dataCitationId}` | `GET {p}/dataCitations/{dataCitation}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/dataCitations/{dataCitationId}` | `PATCH {p}/dataCitations/{dataCitation}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/dataCitations/{dataCitationId}` | `DELETE {p}/dataCitations/{dataCitation}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/funders` | `GET {s}/funders` | they belong to the submission, as before |
| `POST submissions/{submissionId}/publications/{publicationId}/funders` | `POST {s}/funders` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/funders/order` | `PUT {s}/funders/order` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/funders/{funderId}` | `GET {s}/funders/{funder}` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/funders/{funderId}` | `PATCH {s}/funders/{funder}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/funders/{funderId}` | `DELETE {s}/funders/{funder}` |  |
| `GET submissions/{submissionId}/publications/{publicationId}/jats` | `GET {p}/jats` | the document: `GET {p}/jats/xml` |
| `POST submissions/{submissionId}/publications/{publicationId}/jats` | `PUT {p}/jats` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/jats` | `DELETE {p}/jats` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/jats/visibility` | `PATCH {p}` | `jatsPublicVisibility` |
| `GET submissions/{submissionId}/publications/{publicationId}/bodyText` | `GET {p}/bodyText` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/bodyText` | `PUT {p}/bodyText` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/bodyText` | `DELETE {p}/bodyText` |  |
| `POST submissions/{submissionId}/publications/{publicationId}/bodyText` | `POST {p}/bodyText/galley` | `html` |
| `POST submissions/{submissionId}/publications/{publicationId}/bodyText/pdf` | `POST {p}/bodyText/galley` | `uploadId` |

## Files

| Old | New | |
|---|---|---|
| `GET submissions/{submissionId}/files` | `GET {s}/files` |  |
| `POST submissions/{submissionId}/files` | `POST {s}/files` | upload first, with `POST uploads` |
| `GET submissions/{submissionId}/files/{submissionFileId}` | `GET {s}/files/{file}` |  |
| `PUT submissions/{submissionId}/files/{submissionFileId}` | `PATCH {s}/files/{file}` | a new file: `POST {s}/files/{file}/revisions` |
| `DELETE submissions/{submissionId}/files/{submissionFileId}` | `DELETE {s}/files/{file}` |  |
| `GET submissions/{submissionId}/files/{submissionFileId}/download` | `GET {s}/files/{file}/content` |  |
| `PUT submissions/{submissionId}/files/{submissionFileId}/copy` | `POST {s}/files/{file}/copies` |  |
| `GET submissions/{submissionId}/files/review/{reviewId}` | `GET me/reviewAssignments/{ownReview}` | `files`; editors: `GET {s}/files` with `reviewAssignmentId` |
| `GET submissions/{submissionId}/publications/{publicationId}/mediaFiles` | `GET {s}/files` | `fileStages[]=media&publicationId=` |
| `POST submissions/{submissionId}/publications/{publicationId}/mediaFiles` | `POST {s}/files` | `variantType` |
| `POST submissions/{submissionId}/publications/{publicationId}/mediaFiles/link` | `PUT {s}/files/{file}/variant` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/mediaFiles/{submissionFileId}/link` | `PUT {s}/files/{file}/variant` |  |
| `PUT submissions/{submissionId}/publications/{publicationId}/mediaFiles/{submissionFileId}` | `PATCH {s}/files/{file}` |  |
| `DELETE submissions/{submissionId}/publications/{publicationId}/mediaFiles/{submissionFileId}` | `DELETE {s}/files/{file}` |  |
| `POST temporaryFiles` | `POST uploads` | for the site `POST /api/v2/site/uploads` |
| `POST _uploadPublicFile` | `POST publicImages` | for the site `POST /api/v2/site/publicImages` |
| `GET _library` | `GET libraryFiles` | of a submission: `GET {s}/libraryFiles` |
| `GET genres` | `GET genres` |  |
| `GET genres/{genreId}` | `GET genres/{genre}` |  |

## Peer review

| Old | New | |
|---|---|---|
| `GET submissions/{submissionId}/reviewAssignments/{reviewAssignmentId}` | `GET {r}` |  |
| `PUT submissions/{submissionId}/reviewAssignments/{reviewAssignmentId}` | `PATCH {r}` |  |
| `PUT submissions/{submissionId}/reviewAssignments/{reviewAssignmentId}/consider` | `POST {r}/confirm` | back: `POST {r}/revertConfirmation` |
| `GET submissions/{submissionId}/reviewAssignments/{reviewAssignmentId}/review` | `GET {r}/review` |  |
| `PUT submissions/{submissionId}/reviewAssignments/{reviewAssignmentId}/review` | `PATCH {r}/review` |  |
| `PUT reviews/{submissionId}/{reviewAssignmentId}/confirmReview` | `POST {r}/confirm` |  |
| `GET reviews/{submissionId}/{reviewAssignmentId}/export-pdf` | `GET {r}/export` | `format=pdf`, answers with the file |
| `GET reviews/{submissionId}/{reviewAssignmentId}/export-xml` | `GET {r}/export` | `format=xml` |
| `GET reviews/{submissionId}/exports/{fileId}` | `GET {r}/export` | with the file in the first answer |
| `POST reviews/{submissionId}/{reviewAssignmentId}/sendToOrcid` | `POST {r}/orcid/deposit` |  |
| `GET reviews/history/{submissionId}/{reviewRoundId}` | `GET me/reviewAssignments` | `submissionId=` |
| `POST reviews/{submissionId}/{reviewRoundId}/authorResponse/requestResponse` | `POST {a}/request` |  |
| `POST reviews/{submissionId}/{reviewRoundId}/authorResponse` | `POST {a}` |  |
| `GET reviews/{submissionId}/{reviewRoundId}/authorResponse/{responseId}` | `GET {a}` |  |
| `PUT reviews/{submissionId}/{reviewRoundId}/authorResponse/{responseId}` | `PATCH {a}/{authorResponse}` |  |
| `PUT reviews/{submissionId}/{reviewRoundId}/authorResponse/{responseId}/confirmation` | `POST {a}/{authorResponse}/confirm` | back: `POST {a}/{authorResponse}/revertConfirmation` |
| `DELETE reviews/{submissionId}/{reviewRoundId}/authorResponse/{responseId}` | `DELETE {a}/{authorResponse}` |  |
| `GET submissions/{submissionId}/reviewers/suggestions` | `GET {s}/reviewerSuggestions` |  |
| `POST submissions/{submissionId}/reviewers/suggestions` | `POST {s}/reviewerSuggestions` |  |
| `GET submissions/{submissionId}/reviewers/suggestions/{suggestionId}` | `GET {s}/reviewerSuggestions/{reviewerSuggestion}` |  |
| `PUT submissions/{submissionId}/reviewers/suggestions/{suggestionId}` | `PATCH {s}/reviewerSuggestions/{reviewerSuggestion}` |  |
| `DELETE submissions/{submissionId}/reviewers/suggestions/{suggestionId}` | `DELETE {s}/reviewerSuggestions/{reviewerSuggestion}` |  |
| `GET reviewers/recommendations` | `GET reviewerRecommendations` |  |
| `POST reviewers/recommendations` | `POST reviewerRecommendations` |  |
| `GET reviewers/recommendations/{reviewerRecommendationId}` | `GET reviewerRecommendations/{reviewerRecommendation}` |  |
| `PUT reviewers/recommendations/{reviewerRecommendationId}` | `PATCH reviewerRecommendations/{reviewerRecommendation}` |  |
| `PUT reviewers/recommendations/{reviewerRecommendationId}/status` | `PATCH reviewerRecommendations/{reviewerRecommendation}` |  |
| `DELETE reviewers/recommendations/{reviewerRecommendationId}` | `DELETE reviewerRecommendations/{reviewerRecommendation}` |  |
| `GET peerReviews/open/submissions` | `GET publicReviews/{submission}` | one article at a time |
| `GET peerReviews/open/submissions/summary` | `GET publicReviews/{submission}` | `recommendations` |
| `GET peerReviews/open/submissions/{submissionId}` | `GET publicReviews/{submission}` |  |
| `GET peerReviews/open/submissions/{submissionId}/summary` | `GET publicReviews/{submission}` | `recommendations` |

## Tasks and discussions

| Old | New | |
|---|---|---|
| `GET submissions/{submissionId}/stages/{stageId}/tasks` | `GET {s}/tasks` | `stage=` |
| `GET submissions/{submissionId}/stages/{stageId}/tasks/fromTemplate/{templateId}` | `GET {s}/taskTemplates` |  |
| `GET submissions/{submissionId}/stages/{stageId}/tasks/participants` | `GET {s}/taskCandidates` |  |
| `POST submissions/{submissionId}/tasks` | `POST {s}/tasks` |  |
| `GET submissions/{submissionId}/tasks/{taskId}` | `GET {s}/tasks/{task}` |  |
| `PUT submissions/{submissionId}/tasks/{taskId}` | `PATCH {s}/tasks/{task}` |  |
| `DELETE submissions/{submissionId}/tasks/{taskId}` | `DELETE {s}/tasks/{task}` |  |
| `PUT submissions/{submissionId}/tasks/{taskId}/start` | `POST {s}/tasks/{task}/start` |  |
| `PUT submissions/{submissionId}/tasks/{taskId}/close` | `POST {s}/tasks/{task}/close` |  |
| `PUT submissions/{submissionId}/tasks/{taskId}/open` | `POST {s}/tasks/{task}/reopen` |  |
| `POST submissions/{submissionId}/tasks/{taskId}/notes` | `POST {s}/tasks/{task}/messages` |  |
| `DELETE submissions/{submissionId}/tasks/{taskId}/notes/{noteId}` | `DELETE {s}/tasks/{task}/messages/{note}` |  |
| `GET editTaskTemplates` | `GET taskTemplates` |  |
| `POST editTaskTemplates` | `POST taskTemplates` |  |
| `GET editTaskTemplates/variables` | `GET taskTemplates/variables` |  |
| `PUT editTaskTemplates/{templateId}` | `PATCH taskTemplates/{taskTemplate}` |  |
| `DELETE editTaskTemplates/{templateId}` | `DELETE taskTemplates/{taskTemplate}` |  |

## Content of the journal

| Old | New | |
|---|---|---|
| `GET issues` | `GET issues` |  |
| `GET issues/current` | `GET issues` | the one with `isCurrent` |
| `GET issues/{issueId}` | `GET issues/{issue}` |  |
| `GET issues/assignmentOptions` | `GET {p}/publishing` |  |
| `GET sections` | `GET sections` |  |
| `GET sections/{sectionId}` | `GET sections/{section}` |  |
| `GET categories` | `GET categories` |  |
| `GET categories/categoryFormComponent` | `GET categories/{category}` | the form is made in the browser |
| `POST categories` | `POST categories` |  |
| `PUT categories/{categoryId}` | `PATCH categories/{category}` |  |
| `DELETE categories/{categoryId}` | `DELETE categories/{category}` |  |
| `GET contributorRoles` | `GET contributorRoles` |  |
| `GET contributorRoles/identifiers` | `GET contributorRoles` | `type` |
| `GET contributorRoles/{roleId}` | `GET contributorRoles` | in the list |
| `POST contributorRoles` | `POST contributorRoles` |  |
| `PUT contributorRoles/{roleId}` | `PATCH contributorRoles/{contributorRole}` |  |
| `DELETE contributorRoles/{roleId}` | `DELETE contributorRoles/{contributorRole}` |  |
| `GET institutions` | `GET institutions` |  |
| `GET institutions/{institutionId}` | `GET institutions/{institution}` |  |
| `POST institutions` | `POST institutions` |  |
| `PUT institutions/{institutionId}` | `PATCH institutions/{institution}` |  |
| `DELETE institutions/{institutionId}` | `DELETE institutions/{institution}` |  |
| `GET rors` | `GET rorOrganizations` |  |
| `GET rors/{rorId}` | `GET rorOrganizations` | `search=` the ROR ID |
| `POST rors` | `POST rorOrganizations` |  |
| `GET vocabs` | `GET termSuggestions` |  |
| `GET vocabs/interests` | `GET reviewingInterests` |  |

## Website

| Old | New | |
|---|---|---|
| `GET announcements` | `GET announcements` |  |
| `GET announcements/{announcementId}` | `GET announcements/{announcement}` |  |
| `POST announcements` | `POST announcements` |  |
| `PUT announcements/{announcementId}` | `PATCH announcements/{announcement}` |  |
| `DELETE announcements/{announcementId}` | `DELETE announcements/{announcement}` |  |
| `GET highlights` | `GET highlights` |  |
| `GET highlights/{highlightId}` | `GET highlights/{highlight}` |  |
| `POST highlights` | `POST highlights` |  |
| `PUT highlights/{highlightId}` | `PATCH highlights/{highlight}` |  |
| `PUT highlights/order` | `PUT highlights/order` |  |
| `DELETE highlights/{highlightId}` | `DELETE highlights/{highlight}` |  |
| `GET navigationMenus/items` | `GET navigationMenuItems` |  |
| `GET navigationMenus/areas` | `GET navigationMenus` | in `meta` |
| `GET navigationMenus/{navigationMenuId}/items` | `GET navigationMenus/{navigationMenu}` | `items` |
| `POST navigationMenus` | `POST navigationMenus` |  |
| `PUT navigationMenus/{navigationMenuId}` | `PATCH navigationMenus/{navigationMenu}` |  |
| `GET comments/public` | `GET publicComments` |  |
| `POST comments` | `POST comments` |  |
| `GET comments` | `GET comments` |  |
| `GET comments/{commentId}` | `GET comments/{userComment}` |  |
| `DELETE comments/{commentId}` | `DELETE comments/{userComment}` |  |
| `PUT comments/{commentId}/setApproval` | `POST comments/{userComment}/approve` | or `POST comments/{userComment}/hide` |
| `GET comments/{commentId}/reports` | `GET comments/{userComment}/reports` |  |
| `POST comments/{commentId}/reports` | `POST comments/{userComment}/reports` |  |
| `DELETE comments/{commentId}/reports` | `DELETE comments/{userComment}/reports` |  |
| `GET comments/{commentId}/reports/{reportId}` | `GET comments/{userComment}/reports` | in the list |
| `DELETE comments/{commentId}/reports/{reportId}` | `DELETE comments/{userComment}/reports/{report}` |  |

## People

| Old | New | |
|---|---|---|
| `GET users` | `GET users` |  |
| `GET users/{userId}` | `GET users/{user}` |  |
| `GET users/reviewers` | `GET {s}/reviewerCandidates` |  |
| `GET users/report` | `GET statistics/reports/{statisticsReport}` | `users` |
| `PUT users/{userId}/endRole/{userGroupId}` | `DELETE users/{user}/roles/{membership}` |  |
| `PUT users/{userId}/masthead/{userUserGroupId}` | `PATCH users/{user}/roles/{membership}` |  |
| `GET userGroups` | `GET userGroups` |  |
| `GET invitations/{type}` | `GET invitations` |  |
| `GET invitations/{invitationId}` | `GET invitations/{invitation}` |  |
| `POST invitations/add/{type}` | `POST invitations` | all in one request |
| `PUT invitations/{invitationId}/populate` | `POST invitations` |  |
| `PUT invitations/{invitationId}/invite` | `POST invitations` |  |
| `GET invitations/{invitationId}/getMailable` | `GET emails/{key}` |  |
| `PUT invitations/{invitationId}/cancel` | `POST invitations/{invitation}/cancel` |  |

## Email

| Old | New | |
|---|---|---|
| `POST _email` | `POST bulkEmails` |  |
| `GET mailables` | `GET emails` |  |
| `GET mailables/{id}` | `GET emails/{key}` |  |
| `GET emailTemplates` | `GET emailTemplates` |  |
| `GET emailTemplates/{key}` | `GET emailTemplates/{key}` |  |
| `POST emailTemplates` | `POST emailTemplates` |  |
| `PUT emailTemplates/{key}` | `PATCH emailTemplates/{key}` |  |
| `DELETE emailTemplates/{key}` | `DELETE emailTemplates/{key}` |  |
| `DELETE emailTemplates/restoreDefaults` | `POST emailTemplates/reset` |  |

## DOIs

| Old | New | |
|---|---|---|
| `GET dois` | `GET dois/submissions` | and `GET dois/issues` |
| `GET dois/{doiId}` | `GET dois/submissions` | in the lists |
| `POST dois` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT dois/{doiId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `DELETE dois/{doiId}` | `PUT dois/{doiType}/{doiItem}` | `{"doi": null}` |
| `PUT _dois/publications/{publicationId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT _dois/peerReviews/{reviewId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT _dois/issues/{issueId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `PUT _dois/galleys/{galleyId}` | `PUT dois/{doiType}/{doiItem}` |  |
| `POST dois/submissions/assignDois` | `POST dois/{doiAction}` | `assign` |
| `POST dois/issues/assignDois` | `POST dois/{doiAction}` | `assign` |
| `PUT dois/submissions/export` | `POST dois/export` |  |
| `PUT dois/issues/export` | `POST dois/export` |  |
| `GET dois/exports/{fileId}` | `POST dois/export` | answers with the file |
| `PUT dois/submissions/deposit` | `POST dois/{doiAction}` | `deposit` |
| `PUT dois/issues/deposit` | `POST dois/{doiAction}` | `deposit` |
| `PUT dois/submissions/markRegistered` | `POST dois/{doiAction}` | `markRegistered` |
| `PUT dois/issues/markRegistered` | `POST dois/{doiAction}` | `markRegistered` |
| `PUT dois/submissions/markUnregistered` | `POST dois/{doiAction}` | `markUnregistered` |
| `PUT dois/issues/markUnregistered` | `POST dois/{doiAction}` | `markUnregistered` |
| `PUT dois/submissions/markStale` | `POST dois/{doiAction}` | `markStale` |
| `PUT dois/issues/markStale` | `POST dois/{doiAction}` | `markStale` |
| `PUT dois/depositAll` | `POST dois/depositAll` |  |
| `GET crossref/citedBy/{submissionId}` | none | the page of the article has it |

## Statistics

| Old | New | |
|---|---|---|
| `GET stats/publications` | `GET statistics/publications` |  |
| `GET stats/publications/timeline` | `GET statistics/publications/timeline` |  |
| `GET stats/publications/files` | `GET statistics/publications/files` |  |
| `GET stats/publications/countries` | `GET statistics/publications/countries` |  |
| `GET stats/publications/regions` | `GET statistics/publications/regions` |  |
| `GET stats/publications/cities` | `GET statistics/publications/cities` |  |
| `GET stats/publications/{submissionId}` | `GET statistics/publications` | `submissionIds[]=` |
| `GET stats/publications/{submissionId}/timeline` | `GET statistics/publications/timeline` | `submissionIds[]=` |
| `GET stats/issues` | `GET statistics/issues` |  |
| `GET stats/issues/timeline` | `GET statistics/issues/timeline` |  |
| `GET stats/issues/{issueId}` | `GET statistics/issues` | `issueIds[]=` |
| `GET stats/issues/{issueId}/timeline` | `GET statistics/issues/timeline` | `issueIds[]=` |
| `GET stats/contexts` | `GET /api/v2/site/statistics` |  |
| `GET stats/contexts/{contextId}` | `GET /api/v2/site/statistics` |  |
| `GET stats/contexts/timeline` | `GET statistics/context/timeline` |  |
| `GET stats/contexts/{contextId}/timeline` | `GET statistics/context/timeline` |  |
| `GET stats/editorial` | `GET statistics/editorial` |  |
| `GET stats/editorial/averages` | `GET statistics/editorial` |  |
| `GET stats/users` | `GET statistics/users` |  |
| `GET stats/sushi/status` | `GET sushi/status` | the old addresses are redirected |
| `GET stats/sushi/members` | `GET sushi/members` |  |
| `GET stats/sushi/reports` | `GET sushi/reports` |  |
| `GET stats/sushi/reports/pr` | `GET sushi/reports/{reportType}` |  |
| `GET stats/sushi/reports/pr_p1` | `GET sushi/reports/{reportType}` |  |
| `GET stats/sushi/reports/tr` | `GET sushi/reports/{reportType}` |  |
| `GET stats/sushi/reports/tr_j3` | `GET sushi/reports/{reportType}` |  |
| `GET stats/sushi/reports/ir` | `GET sushi/reports/{reportType}` |  |
| `GET stats/sushi/reports/ir_a1` | `GET sushi/reports/{reportType}` |  |

## Settings, plugins and site

| Old | New | |
|---|---|---|
| `GET contexts` | `GET /api/v2/journals` |  |
| `POST contexts` | `POST /api/v2/journals` |  |
| `GET contexts/{contextId}` | `GET /api/v2/journals/{journal}` | settings: `GET settings/{group}` |
| `PUT contexts/{contextId}` | `PATCH settings/{group}` | administrators: `PATCH /api/v2/journals/{journal}` |
| `DELETE contexts/{contextId}` | `DELETE /api/v2/journals/{journal}` |  |
| `GET contexts/{contextId}/theme` | `GET themes` |  |
| `PUT contexts/{contextId}/theme` | `PUT theme` | options: `PATCH plugins/{plugin}/settings` |
| `PUT contexts/{contextId}/registrationAgency` | `PATCH settings/{group}` | `dois` |
| `PUT _payments` | `PATCH settings/{group}` | `payments`; prices: `PATCH fees` |
| `GET plugins/{plugin}/settings` | `GET plugins/{plugin}/settings` |  |
| `PUT plugins/{plugin}/settings` | `PATCH plugins/{plugin}/settings` |  |
| `GET site` | `GET /api/v2/site` |  |
| `PUT site` | `PATCH /api/v2/site` |  |
| `GET site/theme` | `GET /api/v2/{site}/themes` |  |
| `PUT site/theme` | `PUT /api/v2/{site}/theme` |  |
| `GET jobs/all` | `GET /api/v2/site/jobs` |  |
| `GET jobs/failed/all` | `GET /api/v2/site/failedJobs` |  |
| `POST jobs/redispatch/all` | `POST /api/v2/site/failedJobs/retry` |  |
| `POST jobs/redispatch/{jobId}` | `POST /api/v2/site/failedJobs/{failedJob}/retry` |  |
| `DELETE jobs/failed/delete/{jobId}` | `DELETE /api/v2/site/failedJobs/{failedJob}` |  |
| `GET _i18n/ui.js` | none | the texts are part of the scripts |
