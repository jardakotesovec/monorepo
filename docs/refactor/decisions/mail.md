# Decisions: email

## Writing and sending

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 2 | An email that cannot be sent is lost without a trace (study 05 #60) | Tried three times, then an email about a submission is in the log with `date_failed` | Editors have to know that an author was not told | fix | `TemplateMail::failed()`, `EmailLog` |
| 3 | The caller chooses the language | The first language of the recipient that the journal uses and that has a subject and a body. With several recipients or none that fits, the primary language of the journal | One rule | choice | `TemplateMail` |
| 4 | A subject and a body can come from different languages | Both from the same | Mixed languages | fix | `TemplateMail` |
| 6 | An email of the system leaves `{$senderName}` and `{$signature}` in the text | The contact person of the journal | Nobody should receive a placeholder | fix | `SenderVariables` |
| 9 | `{$subscriberDetails}` is the signature of the subscriber | Name, affiliation, phone and email | The default texts present it as the details of the subscriber | choice | `SubscriptionVariables` |
| 10 | `{$inviterRole}` is offered for invitations | Not offered any more. No default text uses it | It is described but never gets a value | fix | `InvitationToRoles` |
| 28 | A "<" or "&" in a title appears as "&amp;lt;" in the subject of an email, or the text behind it is lost | The subject is plain text everywhere: in the window for a letter, in the email and in the notification of a discussion | | fix | `TemplateMail::written()`, `letter.js`, `NotificationText` |
| 29 | An email in the queue leaves with the mailer of the time when it was written, e.g. SMTP after a change to sendmail | With the one that is configured when it leaves | The change is made because the old way does not work | fix | `TemplateMail::__serialize()` |

## Log

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 11 | Whoever sends an email about a submission has to write the log entry as well | Every such email is logged. Those that fit no event type have none | Nothing is forgotten | choice | `LogSentMail` |

## Templates

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 13 | Emptying one language of a changed text brings the installed text back (05 #81, U56 A9) | It stays empty, and the email is not sent in this language. The primary language is always required. A migration removes empty texts of before, which had no effect | What was saved is what is there | fix, please review | `EmailTemplate::text()`, `SaveEmailTemplateRequest`, migration `let_emails_follow_the_journal` |
| 14 | "Reset all" also deletes the additional templates (05 #62) | Only with `deleteAdditional` | Nobody expects to lose texts by a reset | fix | `EmailTemplateController::reset()` |
| 15 | Every editor can use every template | A template can be limited to user groups. Who manages the settings always sees all | Asked for in the plan | choice | `EmailTemplateList::usableBy()` |
| 16 | An email without an installed text cannot be sent | The text comes from the translation files | A plugin or an upgrade can add an email before its text is installed | choice | `EmailTexts::of()`, `MailType` |
| 25 | A changed email with one text can only be restored by "Reset all" (U56 A6) | "Reset" at the email, for this one only | | fix | `useManageEmailsConfig.js` |
| 26 | Two filters of one block narrow the list, so it is empty (U56 A3) | They widen it. Filters of different blocks narrow it | As elsewhere | fix | `filterEmails.js` |
| 27 | The installed signature links to the address at which the journal was created (U56 A13) | It has `{$contextUrl}` and `{$contextName}`. A migration changes signatures that nobody has edited | | fix | `JournalDefaults`, migration `let_emails_follow_the_journal` |

The limit for user groups hides templates in the list. It does not stop an editor from writing the same text.

## Emails to user groups

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 17 | Bulk emails have no link to unsubscribe (05 #64) | They have one. "Messages from the journal" is a new type of notification that everybody can turn off, separate from the consent to news | Large mail providers ask for it. The consent at registration speaks of "publications and announcements" only | choice | `NotificationType::MessageFromJournal`, `NotificationOptOut::fromNews()` |
| 18 | The interface adds up the members of the groups | The server counts every person once, without disabled accounts, ended roles and those who have unsubscribed | The number has to be true | fix | `BulkEmailRecipientsRequest::recipients()` |
| 19 | Nobody in the groups: "sent" | Refused with 422 | | fix | `BulkEmailController` |
| 20 | The copy goes only to a sender who has a role in the journal | To the sender in any case | A site admin expects one, too | fix | `BulkEmailController` |
| 21 | A group that may not get bulk emails: 403 | 422 on `userGroupIds.0` | It is about the input | choice | `BulkEmailRecipientsRequest` |
| 22 | Placeholders in the message are not filled in | They are, e.g. `{$recipientName}` | It is an email like the others | choice | `MessageToUser` |
| 23 | The number in the question leaves out the copy to the sender, and a sender who has a ticked role gets the email twice (U55 A3) | The copy is counted, and nobody gets the email twice | The number has to be true | fix | `BulkEmailRecipientsRequest` |
