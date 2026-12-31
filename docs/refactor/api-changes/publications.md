# API changes: submissions and publications

`…` is `/api/v2/journals/{journal}`, `{s}` is `…/submissions/{submission}`, `{p}` is `{s}/publications/{publication}`. `can` in the answers tells what the user may do. States, stages and types are words, e.g. `versionOfRecord`. An answer `409` has a `code`, e.g. `unpublish_first`.

## Submissions

| Old | New |
|---|---|
| Page `submission` (start) | `GET …/submissionOptions`: languages, sections, roles, and why one cannot submit |
| `POST submissions` | `POST …/submissions` `{"locale", "sectionId", "userGroupId", "title"}`, with `submissionRequirements` and `privacyConsent` if the journal asks for them |
| `GET`, `DELETE submissions/{id}` | `GET`, `DELETE {s}` |
| `PUT submissions/{id}` | `PATCH {s}`, for drafts: `locale`, `sectionId`, `commentsForTheEditors` |
| Page `submission?id=` (wizard) | `GET {s}/wizard`: steps, what is missing in each, and the `categories` to choose from, null if the author is not asked for them. `savedLinkTo` and `confirmationTo` are the addresses that get the link of "Save for Later" and the confirmation |
| `PUT submissions/{id}/saveForLater` | `POST {s}/saveForLater` `{"step"}` |
| `PUT submissions/{id}/submit` | `POST {s}/submit` `{"copyrightAgreed"}`. `GET {s}/wizard` replaces `_validateOnly` |
| `PUT submissions/{id}/publications/{id}/changeLocale` | `PUT {s}/language` `{"locale", "title", "abstract", …}`, texts in the new language |
| `GET _submissions?assignedTo=` for authors, dashboard `mySubmissions` | `GET …/me/submissions?view=&search=&sort=&page=`, `GET …/me/submissionViews` with counts. Filters `sectionIds[]`, `categoryIds[]`, `issueIds[]`, `daysInactive`. A row has `notices` |
| `stages` in the submission, notifications of copyediting and production | `stages` in `GET {s}`: `stage`, `label`, `can.view`, `can.viewWorkflow`. `notices` is what is missing in the present stage. `stageBeforeDone` is the stage to which a submission that is done returns |
| `GET emails/authorEmails`, page `authorDashboard/readSubmissionEmail` | `GET {s}/letters`: `date`, `subject`, `body` of what the editors wrote to the signed-in author |
| `submissions/{id}/funders` | `GET`, `POST {s}/funders`; `GET`, `PATCH`, `DELETE {s}/funders/{id}`; `PUT {s}/funders/order` `{"funderIds"}` |

## Versions

| Old | New |
|---|---|
| `GET submissions/{id}/publications` | `publications` in `GET {s}`, with `url` or `previewUrl` of the page |
| `metadataLocales`, payment data in the page | `languageName`, `can.managePublicationFee` in `GET {s}` |
| `GET`, `DELETE …/publications/{id}` | `GET`, `DELETE {p}` |
| `PUT …/publications/{id}` | `PATCH {p}`. Texts are merged by language, `null` empties |
| Forms `_components/*` | `requirements`, `languages` and `defaultRights` in `GET {p}`. `requirements.galleyPublisherId` says whether galleys have a publisher id, `requirements.access` whether the article can be made open access in a journal with subscriptions, `defaultRights.copyrightYearBasis` where the year comes from |
| `POST …/publications/{id}/version` | `POST {p}/versions` `{"versionStage", "isMinor", "reviewRoundIds"}`, all optional |
| `PUT …/publications/{id}/version`, `PUT …/publications/{id}` with `versionStage` | `PUT {p}/version` `{"versionStage", "isMinor"}`, or `version` with the same in `PATCH {p}`, together with other changes |
| `GET submissions/{id}/nextAvailableVersion` | `GET {s}/nextVersions`, all that can come next |
| Publish form | `GET {p}/publishing`; `identifiers` says which ones are assigned, `versionNameToCome` what a version is called then of which nobody has said what it is |
| `PUT …/publications/{id}/publish`, `unpublish` | `POST {p}/publish`, `POST {p}/unpublish` |
| status 6 and 7 | `issueAssignment` |
| `GET {p}` `urlPublished` | `url`, and `previewUrl` before it is published |
| Page `management/resetPermissions` | `POST …/rights/reset`, answers `202` |

## Parts of a version

| Old | New |
|---|---|
| `…/publications/{id}/contributors` | `GET`, `POST {p}/contributors`; `GET`, `PATCH`, `DELETE {p}/contributors/{id}`. `affiliations` and `roleIds` replace the whole list. 409 `only_author_of_response` if the answer to the reviews would lose its only author |
| `PUT …/contributors/saveOrder` | `PUT {p}/contributors/order` `{"contributorIds"}` |
| `primaryContactId` | the same in `PATCH {p}` |
| `citationsRaw` in the publication | `PUT {p}/citations` `{"text"}` replaces the list, `POST` adds to it and lists in `meta.duplicates` what was there already |
| `…/citations/importAdditionalCitations`, `…/citations/deleteCitationsByPublicationId` | `POST {p}/citations` `{"text"}`, `PUT {p}/citations` `{"text": null}` |
| `…/citations/{id}` | `GET`, `PATCH`, `DELETE {p}/citations/{id}`; `PUT {p}/citations/order` `{"citationIds"}` |
| `…/dataCitations` | `{p}/dataCitations`, the same way |
| Grid `article-galleys-article-galley-grid` | `{p}/galleys`, the same way. The file: `POST {s}/files` with `fileStage: galley` and `galleyId`. A link: `remoteUrl`; then `file` is what comes back without it. `revision` counts its files |
| `POST submissions/{id}/publications` | none, a new version is always made from an earlier one |
| `PUT …/jats/visibility` | `jatsPublicVisibility` in `PATCH {p}` |
| `GET`, `POST`, `DELETE …/jats` | `GET {p}/jats` (null if none was uploaded), `PUT {p}/jats` `{"uploadId"}`, `DELETE {p}/jats`. `GET {p}/jats/xml` is the document, made from the metadata if none was uploaded |
| `…/citations/{id}/reprocessCitation`, `…/citations/reprocessCitationsByPublicationId` | `POST {p}/citations/{id}/reprocess`, `POST {p}/citations/reprocess` |
| `GET`, `PUT …/bodyText?contentLocale=` | `GET {p}/bodyText`: `fileId`, `documents` by language, `citationStyle`; `PUT {p}/bodyText` `{"locale", "document", "citationStyle"}`. Pictures: `POST {s}/files` with `fileStage: dependent` and `parentFileId`, which is the `fileId` |
| `POST …/bodyText`, `POST …/bodyText/pdf` | `POST {p}/bodyText/galley` `{"locale", "html"}` or `{"locale", "uploadId"}` |

## Lookups

| Old | New |
|---|---|
| `GET vocabs?vocab=submissionKeyword&term=` | `GET …/termSuggestions?vocabulary=keywords&locale=en&search=` |
| `GET rors?searchPhrase=` | `GET …/rorOrganizations?search=`; `POST …/rorOrganizations` `{"ror"}` adds one that is not known yet |
| Options inside forms | `GET …/contributorOptions`, `GET …/dataCitationOptions` |
