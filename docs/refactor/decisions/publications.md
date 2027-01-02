# Decisions: submissions and publications

What changes a submission or a version is in `Pkp\Core\Actions\Submissions` and `Pkp\Core\Actions\Publications`, what is missing says `SubmissionCheck` and `PublishingCheck`, who may do it `SubmissionPolicy` and `PublicationPolicy`. Numbers in brackets are the items of study 03 §16.

## Starting and submitting

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The form offers roles that the API refuses, a section editor silently becomes an author, a manager can be turned away (36) | One rule for both: own manager and author roles in the submission stage, or a manager role without stages if there is no other. Whoever has none gets the oldest author role open for registration, otherwise `409 not_an_author` | The form shows what will work | fix | `StartOptions` |
| 2 | A verified ORCID iD of the account is lost (79) | It is copied to the first contributor with its confirmation | | fix | `StartSubmission` |
| 3 | Drafts have a date of submission from the start (34) | Null until submitted. The migration clears it on existing drafts | | fix | migration `2026_02_03_000101` |
| 6 | The language of a scheduled article can change (31) | Refused as soon as a version is scheduled or published | | fix | `ChangeSubmissionLanguage` |
| 7 | Names of contributors stay in the old language | After submission they are copied to the new language where that has none. For a draft only the language is saved, as before: the wizard asks for the missing names | A name is needed in the language of the submission. Authors can write it themselves | choice | `ChangeSubmissionLanguage`, `UpdateDraft` |
| 8 | Required data citations are never asked for (39) | Asked for, like required funders and keywords | | fix | `SubmissionCheck` |
| 9 | Comments for the editors become a discussion in the name of the first author who is assigned | The same, in the name of who submits | | choice | `SubmitSubmission` |
| 10 | Every acknowledgement to a co-author is copied to the journal | One copy, with the mail to the author who submitted | | choice | `TellAuthors` |
| 69 | The email to the other authors names everybody who is assigned as the one who submitted | It names who has submitted | The placeholder means one person | fix | `TellAuthors`, `SubmissionAcknowledgementToOtherAuthors` |
| 11 | Closing submissions does not stop drafts that exist (37) | The same | The author has begun while it was open, and may have worked on it for weeks (U21 A1). Nobody can begin a new one | choice, please review | `StartOptions` |
| 68 | A section that was closed after a draft was begun locks the whole wizard (U21 rule 17) | The author can go on, but not submit. The last step says so and offers "Change" | The text that was typed is not lost behind a notice | choice, please review | `SubmissionCheck` |
| 12 | The mail of "save for later" goes to whoever presses the button (38) | To the authors who are assigned. To who presses the button only if there are none, and the page names who got it | The link is the author's way back | fix | `WizardController` |
| 13 | A submission can be deleted while an article is online | `409 unpublish_first` if a version is published or scheduled | Others may have cited it, and unpublishing tells the DOI agencies | choice | `DeleteSubmission` |
| 14 | Many drafts can be deleted at once (40) | The same, `DELETE submissions` with `ids`, all or none | | | `DeleteSubmission` |

## Metadata

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 16 | After submission, all required metadata must be there on every save | Only what was sent must be complete. Other missing texts block nothing | Otherwise an old article cannot get page numbers before somebody writes keywords | choice | `UpdatePublicationRequest` |
| 19 | An unknown stage is taken as none when a version is made, and anything as `versionIsMinor` can give an error 500 (20) | `422`. What is left out is as before: the same stage, a minor version | | fix | `VersionRequest` |
| 20 | Resetting permissions writes the year 1970 for versions without a date (28) | They get no year | | fix | `DefaultRights` |
| 21 | The reset is done in the request, for every version, also of articles that are not published or were declined (29) | In the background: `202`. Published versions get the settings of the journal, all others lose what was typed in and follow the settings when they are published | A date and a holder of today would be wrong by then. The page speaks of published articles only | choice, please review | `ResetRights` |
| 22 | An automatic copyright holder contains the names of roles (30) | Names only | | fix | `DefaultRights` |

## Contributors, references, funders

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 24 | Deleting the primary contact leaves none (81) | The first contributor takes over. The first one added is the primary contact at once | | fix | `DeleteContributor`, `SaveContributor` |
| 25 | Country is required in the browser only (78) | Optional | | choice | `SaveContributorRequest` |
| 26 | The ROR id of an organisation survives when it becomes a person (80) | What only the former type has is cleared. Persons and organisations have a biography, a web address, affiliations and competing interests, anonymous contributors have none of them | | fix | `SaveContributor` |
| 27 | A ROR id that is not known locally gives an affiliation without a name (82) | `POST rorOrganizations` fetches it first. Affiliations and funders take known ids only | | fix | `RorRegistry` |
| 29 | Saving the raw list deletes all references and reads them again, so corrections are lost | Lines that did not change keep their row and its data | | fix | `SaveReferences` |
| 30 | The main language of the name of a funder is marked as required, but any language will do (85) | Any language will do, and none is marked | Many funders have a name in one language only | choice | `SaveFunderRequest`, `FieldFunder` |
| 31 | Funders belong to the submission, the funding statement to the version (84) | The same | The tables are like this | choice | |

## Versions and publishing

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 32 | What the editor chose for the issue is kept in two extra states of a version, and "schedule only" can publish at once (17) | The states are gone. The choice has a field of its own, `issueAssignment`: `noIssue`, `beforeIssue`, `withIssue`, `publishedIssue`. The migration fills it | A version is queued, scheduled, published or declined, and nothing else | fix | `IssueAssignment`, migration `2026_02_03_000101` |
| 34 | A required plain language summary is not checked (18) | It keeps a version from being published | | fix | `PublishingCheck` |
| 35 | The dialog finds out by trying whether something is missing | `GET publishing` tells problems, warnings, whether the details have to be looked at (`needsDetails`: no stage, or for an article that nobody has confirmed them for this version yet, or that has a date already. A book or a preprint is not asked at all: the window says which number it gets, as in 3.6. Only the new version of an article that is online ahead of its issue keeps that choice, and is not asked about again) and what publishing will do | | choice | `PublishingResource` |
| 36 | Publishing a version without a number | It becomes the next version of record, without an issue if none was chosen | | choice | `PublishPublication` |
| 37 | Only a version of record makes a submission "published" (15) | The same. A published author original stays in the workflow | It belongs to the model of version stages | choice | `UpdateSubmissionStatus`, `FollowPublishing` |
| 38 | Listeners see the old status of the submission (21) | Status and stage are saved before the event | | fix | `PublishPublication` |
| 39 | The number of a published version can change (19) | `409` | It has been cited | fix | `NumberVersion` |
| 40 | Nothing keeps the issue of a scheduled version from being removed, and then it waits for ever | It can only move to another future issue, otherwise `409 unpublish_first` | | fix | `UpdatePublication` |
| 41 | A date of publication in the future does nothing (22) | The same, it is only shown | To publish at a date there are issues | choice | `PublishPublication` |
| 43 | A new version is linked to the review round that has no version yet, if there is only one | The same. The client can also name the rounds | | | `CreateVersion` |
| 44 | A new version is announced to everybody assigned, also to who made it | Not to who made it | | choice | `TellAuthors` |
| 45 | Two versions, galleys or numbers can be made at the same time | One after the other, with a lock on the submission | | fix | `LocksSubmission` |
| 63 | Two versions without a stage that were made on one day have the same name (U49 A9) | The second one gets "#2" | | fix | `SubmissionResource` |
| 64 | Readers do not learn whether a new version is a correction or a retraction (U49 A20) | The type is in the heading, "Amendment Notice: Retraction", also without a summary of changes. Nothing for a usual new version | | fix, please review | Eidos `tab-article` |
| 65 | The same ORCID iD of two contributors warns also if nobody confirmed one of them | Only confirmed iDs are compared | What was not confirmed has a warning of its own | choice | `PublishingCheck` |

## Galleys and JATS

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 46 | A galley can have a file and a link (67) | The file stays when the galley becomes a link, and is there again when the link goes. Readers, search, exports and access see the link only. It can have none of them while it is being made, and readers do not see it then | Trying a link must not lose the file (U46 rule 4b) | fix | `SaveGalley`, `Galley::mimetype()`, `CreateSubmissionFile` |
| 48 | Editing a galley moves it to the end (68) | It stays | | fix | `SaveGalley` |
| 66 | A download of the JATS counts as a view | Only if there is a text in it, not for metadata alone | | fix | `ArticleFileController::jats()` |
| 67 | Who signs in for the JATS stays on the page for signing in, which looks as if it had failed (U48 A19) | They get to the page of the article | | fix | `ArticleFileController::jats()` |

## The check against the specs

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 51 | The history of a submission has a line for some changes of its lists (a funder) and not for others | None for contributors, references, data citations, funders and their order. One when the primary contact changes, and one for each save of metadata that changes something | A list of twenty references would fill the page | choice | `MarkPublicationChanged` |
| 52 | A reference that is in the list already is left out, and the page says "Saved" (U42 A2) | It stays in the box with a message. The API lists it in `meta.duplicates` | | fix | `SaveReferences::append()` |
| 53 | A DOI, arXiv ID or handle of a reference is refused as an address, or stored as typed | All forms of the hint are taken and the bare identifier is stored. `%2F` in a DOI is decoded | What people paste is an address | fix | `UpdateCitationRequest`, `Identifiers::bare()` |
| 54 | Grant numbers are checked at a registry although the check is switched off, or the message appears nowhere | Checked only if the journal wants it and the registry answers. The message is beside the number | The registry must not keep anybody from working | fix | `GrantRegistry` |
| 57 | A language that the journal does not use any more keeps a contributor, a funder or a galley from being saved (U41 A28) | What is stored in it may stay | | fix | `HasSettings::languagesOf()` |
| 58 | The country of a contributor is required, although who submits can have none in the account (U41 A16) | Required for new ones, and for those that have one | Nobody but the author may know it | choice | `contributorForm.js` |
| 59 | The table says that data citations "appear alongside other references", readers never see them (U42 A11) | They are below the references on the page of the article | | fix, please review | `DataCitation::withLinks()`, Eidos `tab-article` |
| 60 | The name of a contributor role is asked for in all languages, but saved without them (U41 A13) | Only the main language is required and marked. Readers in another language see that name | A language that is added later must not block the form | choice | `SaveContributorRoleRequest` |
| 488 | The type of an identifier of a data citation is "ARXIV" in the list | "arXiv" | It is the name of the service | better | `dataCitationLabels.js` |
| 489 | The button to order a list is "Trier" for galleys and funders and "Classer" for contributors and highlights in French, and two words in half of the languages | The one of galleys and funders everywhere. The other one means a purchase or a command in some languages | One thing, one word | better | `ItemTable.vue`, `IssueContentsManager.vue` |
| 494 | Whoever chooses "Major Revision" for a version that is a 1.1 already gets 1.1. Only another stage gives a new number | It becomes 2.0. If the choice stays "Minor", so does the number | The form asks for it, so the answer counts | fix, please review | `NumberVersion` |
