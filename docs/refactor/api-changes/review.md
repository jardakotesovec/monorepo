# API changes: peer review

`…` is `/api/v2/journals/{journal}`, `{submission}` is `…/submissions/{submission}`. Dates without a time are `YYYY-MM-DD`. Enums are words, not numbers.

## For editors

`{review}` is `{submission}/reviewAssignments/{reviewAssignment}`. Each review lists what can be done now in `availableActions`.

| Old | New |
|---|---|
| Review rounds in `GET submissions/{id}` | `GET {submission}/reviewRounds`, `…/{reviewRound}` |
| Defaults of the form "Add reviewer" | `GET {submission}/reviewRounds/{reviewRound}/newAssignment?reviewerId=`: dates, method, forms, files and the letter |
| Grid: create a reviewer, enrol a user | `POST {submission}/reviewerCandidates` with `userId` or the data of the new person (`notify: false` sends no email about the account), if `can.createReviewer` of the round is true. `GET {submission}/reviewerCandidates/usernameSuggestion?givenName=&familyName=` for the username |
| Grid: add a reviewer | `POST {submission}/reviewAssignments` |
| Grid: unassign, cancel, reinstate, resend, remind, thank, email the reviewer | `POST {review}/unassign`, `/cancel`, `/reinstate`, `/resend`, `/remind`, `/thank`, `/message` |
| The text that these forms start with | `GET {review}/letters/{action}`: `templates`, the values of their `variables` by language, and `placeholders` with a description of each |
| Grid: read a review, which also marks it as viewed | `GET {review}/review`, `POST {review}/view` |
| `GET`, `PUT …/reviewAssignments/{reviewId}/review` | `GET`, `PATCH {review}/review`. The first change of a review that is not submitted submits it |
| Grid: accept or decline for the reviewer | `POST {review}/respond` `{"isAccepted": true}` |
| `PUT …/reviewAssignments/{reviewId}/consider`, `PUT reviews/{submissionId}/{reviewId}/confirmReview` | `POST {review}/confirm`, `POST {review}/revertConfirmation` |
| Grid: rate | `PUT {review}/rating` `{"rating": 4}`, `null` removes it |
| Who may read a comment | `PATCH {review}/comments/{comment}` |
| `GET reviews/{submissionId}/{reviewId}/export-xml` | `GET {review}/export?format=xml`, with `forAuthor=1` without what is not for the author |
| `GET reviews/{submissionId}/{reviewId}/export-pdf` | `GET {review}/export?format=html`, a page to print |
| `POST reviews/{submissionId}/{reviewId}/sendToOrcid` | `POST {review}/orcid/deposit`, if `availableActions` has `sendToOrcid`. It is sent in the background |

## For authors

| Old | New |
|---|---|
| `POST reviews/{submissionId}/{roundId}/authorResponse/requestResponse` | `POST {submission}/reviewRounds/{reviewRound}/authorResponse/request`, its text from `GET …/authorResponse/letter`. `message` {subject, body, locale, cc, bcc, uploadIds, submissionFileIds, libraryFileIds} as for the letter of a decision. The other contributors get a copy if the journal wants it |
| `PUT …/authorResponse/{responseId}/confirmation` | `POST …/authorResponse/{authorResponse}/confirm`, `POST …/authorResponse/{authorResponse}/revertConfirmation` |
| `submissions/{id}/reviewers/suggestions` | `{submission}/reviewerSuggestions`, `PATCH` instead of `PUT` |

## For reviewers

`{ownReview}` is `…/me/reviewAssignments/{ownReview}`. Everything else is 404.

| Old | New |
|---|---|
| `GET _submissions/reviewerAssignments` | `GET …/me/reviewAssignments?view=actionRequired`, also `all`, `completed`, `declined`, `published`, `archived`; `sort=(-)submissionId`; the filters `sectionIds`, `issueIds`, `categoryIds`, `daysInactive`; `GET …/me/reviewAssignmentViews` with labels and counts |
| Step 1: accept | `POST {ownReview}/accept` |
| Decline | `GET {ownReview}/declineLetter`, `POST {ownReview}/decline`. `privacyConsent` is only needed to accept |
| Step 2 and "Save for later" | `PATCH {ownReview}/draft` |
| Step 3: submit | `POST {ownReview}/submit` |
| `GET submissions/{id}/files/review/{reviewId}` | `files` and `attachments` in `GET {ownReview}`. Upload: `POST {submission}/files` with `fileStage=reviewAttachment` |

## Setup

| Old | New |
|---|---|
| Grid of review forms | `…/reviewForms`, `PUT …/reviewForms/order`, `POST …/reviewForms/{reviewForm}/copies`. Switch on and off with `PATCH` `{"isActive"}` |
| Grid of its questions, preview | `…/reviewForms/{reviewForm}/elements`, `PUT …/elements/order` |
| `reviewers/recommendations`, `PUT …/{id}/status` | `…/reviewerRecommendations`, `PATCH` with `isActive` |

## Conflicts

A 409 has a `code`. `review_state` means that the review has changed since the screen was loaded: load it again and offer its `availableActions`.
