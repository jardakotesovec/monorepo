# Decisions: editorial workflow

Editorial decisions, participants, tasks and discussions, the lists of editors. What a decision changes is in
`App\Decisions\Rules`, who may take it in `DecisionPolicy`.

## Editorial decisions

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The decision, its emails, the files and the fee are separate steps. If one fails, the others have happened | One request. Everything happens or nothing; emails leave after the commit | A submission could be accepted without its files | fix | `RecordDecision` |
| 2 | Two editors can decide about the same state at the same time | The second gets 409, as does a client that still shows an older review round | | fix | `RecordDecision`, `PossibleDecision::assertPossible()` |
| 3 | A round cannot be cancelled once a reviewer has answered | The same, and neither if the authors have sent revisions | They would be deleted | choice | `Rules\CancelReviewRound` |
| 4 | Cancelling a round deletes the decision that did it, by a foreign key | The decision stays, without its round. The files of the round are deleted | The history must tell what happened | fix | `RecordDecision`, `DiscardReviewRound` |
| 5 | An editor who can only recommend is not part of the discussion about the recommendation (U34 A4) | They are | Others may ask what they meant | choice, please review | `SendDecisionLetters` |
| 6 | An editor who can only recommend can send a submission to review | The same, nothing else in the first stage | Kept | choice | `DecisionOptions::allowed()` |
| 9 | The request for revisions stays among the notifications | The next decision ends it | It is not true any more | fix | `RecordDecision::notifyAuthors()` |
| 10 | The request for the fee goes to the authors, the payment belongs to the first one. "Waive" asks them all the same (U34 OJS1) | Every author can pay it. Asking again replaces the earlier request. `requestFee: false` records the fee as waived, so that the article can be published | | fix | `RecordDecision`, `RequestPublicationFee`, `OpenPaymentPolicy::pay()` |
| 13 | The copy of a letter for the other contributors calls all assigned authors "the submitting author" (U34 A14) | It names the first of those who got the letter, who usually has submitted | The placeholder of the template means one person | fix | `OtherAuthorsInformed` |
| 75 | A submission that goes back from Copyediting without ever having been in review: the button says "Move to Submission", the text of the email speaks of the review (U32 A1) | It has an email of its own, `EDITOR_DECISION_BACK_TO_SUBMISSION`, which journals can change | | fix, please review | `BackToSubmission`, `BackFromCopyediting` |
| 14 | After a decision about which nobody could be told, the closing text still says that the author was notified (U34 A2) | It says that nobody was | | fix | `DecisionStepsResource` |
| 15 | The page of a decision opens for a round that is over (U34 A11) | 409 `round_is_over`, as when it is recorded | | fix | `DecisionController::steps()` |

## Participants

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 22 | The last author can be removed | 409 `last_author` | Nobody could answer the editors | choice, please review | `RemoveParticipant` |
| 23 | The last editor can be removed, and nobody is told | Allowed. The managers are asked for an editor again | | choice | `RemoveParticipant`, `AskForEditor` |
| 24 | Whoever is removed leaves all tasks and discussions, unless they are a manager | Only those of the stages they have no access to any more | They can have another role | fix | `RemoveParticipant` |
| 26 | A change of the options is logged as another assignment (U35 A7) | A line of its own, only if something has changed | One can see who has given which rights | fix | `UpdateParticipant` |
| 28 | "Request Copyedit" and "Ready for Production" raise a task among the notifications that nothing takes away (U32 A4, U33 A2) | It goes when the submission leaves the stage, and that of the sender's own request also with "Galleys Complete" | The work is done | fix, please review | `FollowWorkRequests` |
| 30 | "Only allowed to recommend" holds for managers who are assigned with it | The same, in all stages. They can still end their own assignment | Whoever is asked for advice only shall not decide by mistake | choice | `AccessResolver::implicitGrant()` |
| 31 | "Notification sent to users." is a line of the history, besides that of the email | Only the email is | It says the same with more details. The discussion has a history, too | choice | |
| 32 | The message to a participant of the first stage ends with "This is an automated message" (U35 A15) | With the signature of the sender, in new journals. Journals that have the old text keep it | It could have been changed | fix | `JournalDefaults` |

## Tasks and discussions

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 40 | The writer gets an email about the own message (U37 A3) | Only the others | | fix | `AddMessage` |
| 41 | A task whose date is over cannot be saved (U37 A34). It is overdue already on that day, and also when it is closed | The date is checked only if it changes. Overdue from the next day on and until it is closed | | fix | `SaveTaskRequest`, `EditorialTask::isOverdue()` |
| 42 | The responsible participant cannot save, because the form always sends the text (U37 A6) | They change everything but the text of somebody else | | fix | `EditorialTaskPolicy::updateText()` |
| 47 | A closed discussion can be answered | The same | Kept | choice | `EditorialTaskPolicy::reply()` |
| 49 | Automatic tasks are not in the history (U37 A18) | They are, begun by the system. Each template once for a submission, also if the stage is reached twice | | choice | `CreateTasksOfStage` |
| 50 | The window for a new task says that a template fills in the participants, but it never does (U37 A5) | It fills in name, text and due date, and says so. The roles of a template limit who can use it | Who can use a template says nothing about who shall take part | fix | `TaskTemplateController::usable()` |
| 51 | A discussion that becomes a task is not begun although "Begin Task Upon Saving" is chosen, and its history says it began as a task (U37 A25, A28) | It is begun if that is chosen. The history has a line for the change, and what was before stays as it was | | fix | `UpdateTask`, `TaskLogEvent::BecameTask` |
| 52 | A discussion with one remaining participant cannot be saved (U37 A20) | It can be changed as long as nobody is taken off. A new one still needs two | Its name could not be corrected any more | choice | `SaveTaskRequest` |
| 53 | The column "Activity" has the last event | The last message and the last change, if there are both | As the specification says (U37 Rule 4) | fix | `EditorialTask::latestEvents()` |
| 54 | `{$signature}` stays in the text if the writer does not take part (U37 A31) | Filled in from the writer. `{$recipientName}` stays open until somebody else takes part | | fix | `TaskText` |

## Lists of editors

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 60 | A review is overdue already on the day it is due | From the next day on, in lists, workflow and reminders | The reviewer has that day | fix | `ReviewAssignment::overdue()` |
| 61 | The list of submitted reviews has also those that were declined or cancelled later | Without them | | fix | `EditorialSubmissions` |
| 62 | "Assigned to me" counts also what one wrote or reviews, in some places | Only what one is assigned to in an editorial role that one still has | | fix | `EditorialSubmissions::assignedTo()` |
| 64 | The words of a search are looked for in all states and stages in a list of its own | The same without `view`; with `view` in that list | | choice | `EditorialSubmissionController` |
| 65 | Newest submission first | The same, by number | Drafts have no date | choice | `ListEditorialSubmissionsRequest` |
| 67 | The interface works out what to do next, from numbers of states | The server says it, for the reader: `notices` | Other clients need it too | choice | `EditorialNotices` |
| 68 | The monthly reminder counts also what one wrote or reviews, and says nothing about recommendations and about revisions for a new round | Only what one is assigned to as an editor, with these states | | fix | `SendEditorialReminders` |
