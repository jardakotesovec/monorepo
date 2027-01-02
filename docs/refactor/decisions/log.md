# Decisions: activity log, notifications, audit log, housekeeping

## Activity log

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Uploading a new version of a file is "uploaded" in the history of the file and "revised" in that of the submission | The same event in both | One thing happened | fix | `ActivityLog::recordFile()` |
| 7 | Entries of the same second change places between two views | Newest first, always in the same order | Paging would skip or repeat entries | fix | `SubmissionActivity` |
| 8 | Corrections of review comments that only editors may read are missing | Shown to everybody who may read the review | They are the ones that matter most | choice | `SubmissionActivity` |
| 9 | Events and emails are two lists | One list, `kind` tells them apart | One story in the order it happened | choice | `SubmissionActivity` |
| 10 | An email that could not be sent looks like the others | `failedAt` in the list and in the email | | fix | `ActivityResource` |
| 547 | The changes of a review are in a window "View Review", with "Updated Comments" above "Previous Comments" | The window is "View changes", as the action that opens it, and has "Before" and "After" side by side, as for other changes | Two texts beside each other are easier to compare | better | `ActivityChangesModal.vue` |

## Notifications

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 20 | Turning something off in one journal turns it off in all, when it goes to many users | In that journal only (05 §13.4) | The form is per journal | fix | `NotificationPreferences` |
| 21 | Notifications nobody can see anywhere are stored for every reader, e.g. for an announcement | Such types are only sent by email. Old rows stay, and are not listed | Thousands of rows without a use | choice | `NotificationType::isListed()` |
| 22 | Two checkboxes per type, "block" and "block email", which can contradict each other | One choice: none, app, email, appAndEmail. Each type offers what it supports | No impossible combinations | choice | `NotificationDelivery` |
| 24 | Some notifications pile up, others replace the earlier one | A new one of the same type about the same thing replaces the old one and is unread again | One line per thing that needs attention | choice | `Notifier` |
| 26 | The link in an email turns off everything that is not ticked on its page, also types chosen earlier | It turns off emails of the types that are ticked, and nothing else. The notification in the application stays | Nobody expects more | fix | `UnsubscribeController` |
| 27 | "One click" of mail programs is probably refused | Works (RFC 8058) for the type of the email | Large mail providers ask for it | fix | `UnsubscribeController` |
| 29 | Notices about the state of a submission ("assign an editor", "round status") are rows without a user | Not written here. The lists and pages work them out from the submission | A state that is stored twice gets out of step | choice | `NotificationType::isListed()` |
| 30 | A task about a discussion opens the submission where it is now, without the discussion if that is of another stage (U05 A18) | The page of the stage of the discussion. The same from the link in the email | | fix | `Page::submission()` |
| 31 | The link in the email about a discussion is for editors, and refuses the author (U05 A16) | Everybody gets their own page. Authors who open an address of the editors with a submission are led to theirs, which also helps with older emails and texts of the journal | | fix | `TaskNotice::readBy()`, `dashboardRoutes.js` |
| 32 | The page to unsubscribe offers the statistics report also if the journal does not send it (U05 A9) | Neither this page nor the profile does | | fix | `NotificationPreferences` |
| 33 | Section editors never see the number of new notifications on the public pages, nobody does in several languages, and on the site it is hidden (U05 A3, A13, A15) | Everybody with a dashboard sees it beside "Dashboard", on the site only its administrators | | fix | `SiteComposer` |

## Housekeeping

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 61 | Every night invitations without an expiry date are deleted, including those still being prepared | Drafts are kept for a month after the last change | Somebody may continue tomorrow | fix | `Invitation::prunable()` |
