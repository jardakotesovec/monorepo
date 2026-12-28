# Decisions: peer review

"04 14.x" is a finding in study 04, "Uxx Ayy" one in the feature specs.

## Rounds and status

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | A review is overdue on the day it is due, an answer only after it (04 14.16) | Both after the end of the day | One rule | fix | `ReviewAssignment::status()`, `overdue()` |
| 2 | A request that was sent again never becomes overdue and cannot be reminded (04 14.17, U27 A47) | It does | Editors have to notice it | fix | `ReviewAssignment::status()` |
| 3 | A round in which everybody declined counts as "reviews completed" (U26 A4) | Reviewers are needed | Nothing was reviewed | fix | `ReviewRoundProgress` |
| 4 | A later decision makes the round forget the revised files, and a changed file name counts as a revision (04 14.11a, 14.12) | Only new or replaced files since the last request for revisions count | The status has to say whether the authors have answered | fix | `ReviewRoundProgress` |
| 5 | After a revised file is deleted the authors are not asked for revisions again (04 14.34) | They are | The task is open again | fix | `FollowRevisions` |

## Assigning reviewers

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 7 | A reviewer can be added to a past round or after the review stage (U26 A8) | 409 `round_is_over` | It has no effect on anything | fix | `AssignReviewer::check()` |
| 8 | Adding somebody who is in the round already is a server error (04 14.39) | 409 `already_assigned`, also for two editors at the same time | | fix | `AssignReviewer` |
| 10 | A form that was switched off is still chosen because the section names it | No form | It is not in use any more | fix | `ReviewDefaults` |
| 11 | A deadline of 0 weeks means today | 3 weeks to answer and 4 to review, as without a setting | A deadline that has passed at once helps nobody | choice | `ReviewDefaults` |
| 12 | Texts of letters can be empty, which sends a blank email or fails (U27 A13, A18) | A letter that is sent has a subject and a body. Without `notify` none is sent | | fix | `WritesNotice` |
| 13 | A reviewer who is unassigned gets the letter for a cancelled review (04 14.21, U27 A26) | `REVIEWER_UNASSIGN` | | fix | `WithdrawReviewer` |
| 14 | A reminder disappears from the history when the reviewer answers (U27 A15) | It stays | It is history | fix | `AnswerReviewRequest` |

## Reminders

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | The reminder after the due date is sent only if there was one before it (04 14.14, U29 A1) | One before and one after, each once. A reminder by an editor after the due date replaces the automatic one | | fix | `SendReviewReminders` |
| 21 | Reminders are sent for a journal that is not enabled | They are not. Nor to disabled users | Nobody can open such a journal | choice | `SendReviewReminders` |

## For reviewers

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 22 | A comment that was saved cannot be emptied (04 14.23, U28 A4) | It can | | fix | `ReviewContent::writeTo()` |
| 23 | A recommendation that was switched off can be submitted (U28 A20) | Only if it was chosen before | | fix | `WritesReview` |

## Reading and confirming reviews

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 28 | A review without a recommendation can be confirmed through the API | 409 `recommendation_missing` if the journal has recommendations | As in the interface | fix | `ConsiderReview` |
| 29 | Editors see nothing before the review is submitted | They also see the draft, marked by the status | They can submit it for the reviewer, and have to know what they submit | choice, please review | `ReviewContentResource` |
| 30 | A blank answer to a drop-down shows the first option (U27 A57). A question without options breaks the export (A58) | No answer is no answer | | fix | `ReviewFormElement::chosen()` |
| 31 | The XML names CC BY 4.0 for every review | The licence of the publication, or none | The journal decides about the licence | fix | `ReviewExport` |
| 32 | Export as PDF, which fails for reviews with a form (U27 A55) | PDF, printable HTML and XML, also with a form | See O70 in [interop.md](interop.md) | fix | `ReviewExport` |

## Review forms and recommendations

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 34 | Languages of options are stored with gaps, so translations can move to another option (04 14.38) | Every language has all options | Answers point to the position. Old answers cannot be repaired | fix | `ReviewFormElement` |

## Suggestions and responses of authors

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 36 | The email of a suggestion is compared with upper and lower case (04 14.39, U31 A6) | Without | | fix | `AssignReviewer`, `ChangeReviewerSuggestions` |
| 39 | Authors can respond when asked, when revisions are requested and after acceptance | Also when a resubmission is requested, and after they have sent the revised files | They want to explain what they changed | choice | `AuthorResponseRules::canRespond()` |

## After the comparison with the feature specs

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 45 | The setting `rate_reviewer_on_quality` is in the schema, no screen has it, and editors can always rate | The setting is gone, a submitted review can be rated | Nothing ever used it | choice | `ReviewAction::Rate` |
| 46 | "Modify Review" is offered for a declined request and refused (U27 A30) | Not offered. "Edit" and "Cancel Reviewer" are, and a cancelled request counts as cancelled, also if it was declined before | | fix | `ReviewAction`, `ReviewAssignment::status()` |
| 47 | Changed dates of a declined request are told to the reviewer | They are not | They have said no | choice | `UpdateReviewAssignment` |
| 49 | Editors get an email for every revised file | One a day, unless they have signed in since the last one | The rule of the spec (U26) | fix | `FollowRevisions` |
| 51 | An editor who saves a review that is not submitted submits it without knowing (U27 A29) | The window and its question say so | | fix | `ReviewEditModal` |
| 52 | A reviewer who has not answered about competing interests is logged as "YES" (U27 A39) | "None", or not answered | | fix | `EditReview`, `ReviewContentResource` |
| 53 | A reviewer can say to have competing interests and leave the explanation empty | The explanation is required | The answer alone helps nobody | choice, please review | `competingInterestsFields.js` |
| 54 | Authors lose sight of their suggestions when they submit (U31 A4) | They stay on the Submission stage, to read. They do not say what became of them (37) | It is their own text | choice, please review | `useWorkflowConfig` |
| 55 | The ORCID iD of a suggestion is seen only in its form (U31 A2) | Also in the list and the details for editors | It helps to find the right person | fix | `ReviewerSuggestionManager` |
| 56 | "Previous Reviews" lists the own review, and unfinished rounds with an empty date (U28 A2, A12) | Earlier rounds only, with what happened in them: submitted, declined or not completed | | fix | `OwnReviews` |
| 57 | Changed review assignments promise a link to unsubscribe that does nothing (U27 A12) | "Review assignment updated." is a notification that can be turned off | | fix | `NotificationCategory` |
| 58 | A contributor who is named in the answer to the reviews is deleted without a word (U30 A20) | The question before deleting says so. The only one who is named cannot be deleted: 409 `only_author_of_response` | An answer without a name says nothing. The editors change its authors first, then they can correct the list | fix | `DeleteContributor`, `ContributorResource::hasAuthorResponse` |
| 59 | A link to a file shows JSON to people who are signed out or may not read it (U28 A6) | The page for signing in, or the one that says that access is missing. Programs get JSON as before | | fix | `ProblemDetails::isFor()` |
| 62 | "Read Round N Review" does not say which files were sent for review (U28 A13) | They are listed, with links | They are what the review is about | fix | `PreviousReviewModal` |
| 64 | After a review round is cancelled or a decline is taken back, the authors are not asked for their revisions again (U26) | They are, if the round that is open now waits for them | The task follows from the state of the round | fix | `ReviewRoundStatus::request()` |
