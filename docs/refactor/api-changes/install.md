# API changes: site, journals, settings

`…` is `/api/v2`. Everything under `…/site`, and creating, changing, ordering and deleting journals, is for site
administrators, in a browser, with a password that was entered lately. Otherwise the answer is 403, or 423 when
the password is needed.

## Site

| Old | New |
|---|---|
| `GET`, `PUT /index/api/v1/site` | `GET`, `PATCH …/site` |
| `temporaryFiles` for its images | `POST …/site/uploads`, then `{"pageHeaderTitleImage": {"en": {"uploadId": 5, "altText": "…"}}}`, `{"styleSheet": {"uploadId": 6}}` |
| Grid `admin-language-grid-handler` | `GET …/site/languages`, `POST` `{"locales": ["de"]}`, `PATCH …/site/languages/{locale}` `{"isEnabled", "isPrimary": true}`, `DELETE …/site/languages/{locale}`. All answer with the list |
| `GET`, `PUT site/theme` | `GET …/site/themes` (`name`, `title`, `description`, `isActive`), `PUT …/site/theme` `{"name": "eidos"}`. The options are the settings of the theme as a plugin, `…/site/plugins/{name}/settings` |
| The blocks for `sidebar`, in the form from PHP | `GET …/site/sidebarBlocks` (`key`, `title`) |
| Countries in the form of a journal | `GET …/site/countries` |
| `pkp.currentUser` in pages of the administration | `GET …/site/me`: as in a journal, with `context: null`. `…/site/me/notifications` and `…/site/me/impersonation` too. `mustConfirmPassword` says that the password is needed before the administration opens |
| `admin/systemInfo` | `GET …/site/system` |
| `admin/clearDataCache`, `admin/clearTemplateCache` | `DELETE …/site/cache` |
| `admin/expireSessions` | `DELETE …/site/sessions` |
| `GET jobs/all` | `GET …/site/jobs` with `page`, `perPage`. `meta.isQueueReadable` is false, and the list empty, if the jobs do not wait in the database. The number and the oldest are in `GET …/site/system` |
| `POST jobs/redispatch/{id}`, `jobs/redispatch/all` | `POST …/site/failedJobs/{id}/retry`, `POST …/site/failedJobs/retry` |
| `DELETE jobs/failed/delete/{id}` | `DELETE …/site/failedJobs/{id}`, `DELETE …/site/failedJobs` for all |

## Journals

OMP and OPS have the same addresses with `presses` and `servers`. `GET …/journals/{path}/settings/{group}` answers 404 for a group that an application does not have.

| Old | New |
|---|---|
| `GET contexts` | `GET …/journals` with `page`, `perPage`, `search`, `isEnabled`. Administrators see all, others those in which they have a role |
| `POST contexts` | `POST …/journals` with `path` (was `urlPath`), `name`, `acronym`, `contactName`, `contactEmail`, `country`; optional `primaryLocale`, `locales`, `isEnabled`, `description`, `abbreviation` |
| `GET contexts/{id}` | `GET …/journals/{path}` for the basics, `GET …/journals/{path}/settings/{group}` |
| `PUT contexts/{id}` | `PATCH …/journals/{path}` for what administrators decide, `PATCH …/journals/{path}/settings/{group}` for managers |
| `DELETE contexts/{id}` | `DELETE …/journals/{path}`. Answers 202, the work is done in the background |
| Grid `context-grid-handler`: order | `PUT …/journals/order` `{"contextIds": [3, 1, 2]}`, the same in every application |
| Grid `language-grid-handler` | `GET …/journals/{path}/languages`, `POST` `{"locales": ["eu"]}` for submissions, `PATCH …/languages/{locale}` with `isOnWebsite`, `isInForms`, `isForSubmissions`, `isForSubmissionMetadata`, `isPrimary`, `isSubmissionDefault`, `DELETE …/languages/{locale}`, `POST …/languages/{locale}/restore` for the default texts |
| `PUT contexts/{id}/theme` | `GET …/journals/{path}/themes`, `PUT …/journals/{path}/theme`, `GET …/journals/{path}/sidebarBlocks`, as for the site |
| `contexts/{id}/registrationAgency`, `_payments` | `PATCH …/journals/{path}/settings/dois`, `PATCH …/journals/{path}/settings/payments`; prices in `PATCH …/journals/{path}/fees` |

Groups of settings: `masthead`, `contact`, `appearance`, `editorialMasthead`, `information`, `privacy`, `lists`, `dates`,
`announcements`, `comments`, `submission`, `metadata`, `review`, `emails`, `license`, `dois`, `indexing`, `access`,
`payments`, `subscriptions`, `statistics`, `archiving`, `orcid`, `plugins`. `App\Journal\SettingsOfJournals` and `Pkp\Core\Context\CommonSettings` list what is in them.

The names of settings are the old ones, except `restrictArticleAccess`: it is `restrictWorkAccess` in all applications. Values that are one of a few are words now: `keywords` is `off`, `enabled`,
`requested` or `required`; `publishingMode` is `openAccess`, `subscription` or `none`; `defaultReviewMode` is `anonymous`,
`doubleAnonymous` or `open`.

Some groups also have what a form needs to offer, which cannot be changed there: `dois` has `registrationAgencies`
(`name`, `title`, `types`, `plugin` with its settings, `problems`), `emails` has `canSetEnvelopeSender` and `signatureVariables`, `payments` has `paymentMethods`
and `currencies`, `statistics` has `availableGeoLevels`, `hasInstitutionStatistics` and `hasPublicSushiApi`,
`archiving` has `isClosedToVisitors`, `orcid` has `siteOrcidApiType` and `siteOrcidClientId`.

`registrationAgency` and `paymentPluginName` must be the name of one that is there. An agency allows in `enabledDoiTypes`
only the types that it registers; types it does not take are dropped when it is chosen.
