# Decisions: editorial interface

The pages for editors, managers and authors in `lib/ui-library/src`, by group of screens.

## All screens

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Some panels ask before changes are lost, others close at once | All forms in panels ask, and only if something was changed. "Cancel" asks like the button that closes the panel | | fix | `BuiltForm`, `useFormChanged` |
| 2 | Plugins change forms with a hook on the server | They change them in the browser, by the name of the form: `builtForm_{id}`, `settingsForm_{id}` | One way for all forms | choice | `builtFormStore`, `settingsFormStore` |
| 3 | A page that is not for the user is refused by the server | The page says so. Data is still protected by the API alone | | choice | `meta.requires` in `router.js` |
| 4 | What the server says about wrong input is partly English, with technical names of fields | In the language of the user, from the messages `validator.*` that were translated before. English is left for the few rules without such a message | | fix | `Pkp\Core\Translation\Translator` |
| 5 | English text in a form of an Arabic interface runs from the right, with the full stop in front | Text in a field runs as its language does | | fix | `FieldText`, `FieldTextarea` |
| 6 | The list of users forgets search and page when it is left | They are in the address, as in the other lists | | fix | `userAccessManagerStore` |
| 7 | Escape does not close the menu of the user (U08 A25) | It does |  | fix | `Dropdown` |
| 8 | Some lists show dates in the time zone of the browser, a day off for part of the day (U36 A32) | All in the time zone of the site, as in emails and on the pages of the journal | | fix | `dateUtils.js` |
| 9 | In an Arabic interface an English title in a table or window runs from the right, and so does a message that is not translated yet. Arrows and indents are on the wrong side | They run as their language does and stay on the side of the others. The interface is mirrored as a whole | | fix | `dir="auto"`, `Translator`, `_global.less` |
| 10 | An address of the editorial interface that leads nowhere has the status 404 | The page "not found" comes with the status 200. Only the browser knows the pages. The API answers 404 | | choice | `packages/core/routes/web/editorial.php` |
| 11 | A form that is refused says that required fields are missing, whatever the mistake is | It says how many errors there are, with a way from one to the next. What is wrong stands at each field | | choice | `FormErrors.vue` |
| 12 | The number of overdue reviews in the menu is always coloured | Only above zero | Colour says that there is something to do | choice | `menu.js` |
| 13 | A list of submissions is loaded again after any window over it was closed | Only after something was changed there, or the submission itself was open | | choice | `dashboardPageStore` |
| 15 | In a question before something is deleted "Cancel" is red | The button that deletes is red | It is the one to think about | choice | `useConfirmedRequest()` |
| 16 | "Order" is there for every list, also with one item or none. While rows are put in order the other buttons are greyed | Only with two items or more. While rows are put in order only "Save Order" and "Cancel ordering" are there | There is nothing to order, and one thing is done at a time | choice | `ItemTable` |
| 17 | Some forms in panels have a button "Cancel" beside "Save", others do not | Only a panel that lies over another part of the same work has it, e.g. "Modify Review". The others are closed with the button of the panel, which asks if something was changed | One way to leave them, as in the panels that were made with Vue before | choice | `BuiltFormModal` |
| 18 | Letters in a field for a number lead to a message of the server | The browser takes only what can be a number. What is none, such as "8e", is refused in the form with the same message |  | choice | `FieldText` |
| 19 | After a save was refused, "Save" stays grey until a field that was refused is changed | Any change makes it usable again, in all forms | What the server refused can depend on several fields | choice | `useForm()` |

## Workflow and distribution settings, emails, comments

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Settings pages are PHP templates with forms from PHP, and grids in frames of their own | Two pages with tabs. The open tab is in the address (`#review/reviewForms`), a tab is loaded when it is first opened. Plugins add tabs to `settingsPage_workflow` and fields to `settingsForm_{id}` | One way for all settings | choice | `pages/settings` |
| 2 | The instructions for manual payments are in the settings of a plugin | They are in the payments form, shown when manual payment is chosen | Manual payment is part of the application now, and cannot be used without them | choice | `distributionForms.js` |
| 3 | The PKP Preservation Network has a tab below Archiving | It is not there. A plugin can add its tab | The plugin does not exist for the new application | choice, please review | `distributionTabs.js` |
| 4 | The statistics tab is always there, sometimes empty | Only when the site leaves the journal something to choose | | fix | `DistributionSettingsPage` |
| 5 | The publisher library has one table for each type of file | One table with a column for the type, sorted by it | Shorter, and nothing is hidden | choice | `LibraryFileManager` |
| 6 | After a review form is created, the list is shown again | The form opens at its items | A form without items is no use | choice | `ReviewFormManager` |
| 7 | The preview of a review form is a page of its own | A tab beside the items. Forms that reviewers have used can only be previewed | | choice | `ReviewFormModal` |
| 8 | "Dependent" and "supplementary" of a component are two fields with one label | One field with two boxes | Said once by screen readers | choice | `genreForm.js` |
| 9 | "Reset All" emails also deletes the templates that were added, and does not say so | It does the same and says so | | fix | `manager.emails.resetAll.message` |
| 10 | Filters of emails: an email must have all that is chosen, also two roles in "Sent To" | One of the roles is enough, see [mail.md](mail.md) 26 | Two roles found nothing | fix | `filterEmails` |
| 12 | The panel of a comment closes after "Approve" and "Hide" and the list keeps its old state | It closes and the list is loaded again | | fix | `userCommentStore` |
| 13 | An error in one item of a list (`options.1.en`) is not shown | The field with the list shows it | Nobody knew why the form was not saved | fix | `formHelpers.sortErrors()` |
| 14 | Links in descriptions have the colour of links from a stylesheet of the old application | From `app.less` of the library | They could not be told from text | fix | `styles/app.less` |

## Journal and website settings, announcements, institutions

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The tab for the theme is there also without a theme to choose from | The same. The options of a theme are a form of its own below the choice, made like that of any plugin | Each theme has other options | choice | `ThemeSettings` |
| 3 | Plugins are listed by category, with upload, upgrade and delete | One list with a search. Installing is a matter of the server | Plugins have no categories any more | choice | `PluginManager` |
| 5 | Site-wide plugins are in the list of every journal | Only for site administrators, who see them there but change them on the site | Nobody else can do anything with them | choice | `PluginPolicy` |
| 6 | The masthead tab saves the order of the roles only after they were moved | It always sends all roles in the order shown | What is seen is what is saved | choice | `websiteForms.js` |
| 7 | After another date format is chosen, only the label of "Date & Time" changes, the format stays | The format follows, unless the journal has written its own | | fix | `dateFormats.js` |
| 8 | A menu can only be arranged by dragging | Every item also has a menu of moves, for the keyboard and for screen readers | | fix | `NavigationMenuEditor` |
| 9 | Areas are shown by their names in the code, "primary" | By those that the theme gives them. The area of another theme stays as it is until somebody chooses again | | choice | `menuItems.js` |
| 10 | A menu item has to have a title | Only a custom page and an address on another site. The others may use the title of their type in the language of the reader | The API already does it | choice | `navigationMenuItemForm.js` |
| 12 | Languages for submissions are added and removed in one list of checkboxes | Languages are added with a search, and each has "Remove". Submissions in the language stay as they are, and the question says so | The list has some hundred languages | choice | `LanguageManager` |
| 13 | After languages or date formats have changed, forms that are open keep the old ones until the page is loaded again | They follow at once. What was not saved in them is lost | | fix | `runtime.js`, `settingsFormStore` |
| 14 | Before a type of announcements is deleted, a warning says that its announcements go too. They do not | It says that they stay without a type | | fix | `manager.announcementTypes.confirmDeleteType` |
| 15 | An announcement cannot lose its type | "None" can be chosen | | fix | `announcementForm.js` |
| 16 | A form with rich text asks about changes that nobody made | Languages without a text do not count as a change | | fix | `useFormChanged` |
| 17 | The settings of a section are partly checkboxes for what is allowed, partly for what is not | One list, with the wording of before. "Inactive" can also be changed in the table, after a question | | choice | `sectionOptions.js` |
| 18 | A screen reader reads the button "up" of a role in the masthead as the name of the role | It reads "Increase position of …" | | fix | `FieldOptions` |
| 19 | An empty "Custom" for the short date leaves only the time on the screens of the editors (U10 A9) | The usual date of the language takes its place, also in "Date & Time" |  | fix | `dateFormats.js` |
| 20 | Custom pages have headings in the editor, static pages full screen (U09) | One editor with both, for custom pages and custom blocks |  | choice | `PAGE_EDITOR` |

## People

Users & Roles, invitations, the own profile, notifications.

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The page where an invited person accepts is a Vue application of its own | A page made by the server | It has to work without a session, and it is a short form | choice | `Auth/InvitationController` |
| 3 | An invitation is saved with each step of the wizard, so that unfinished ones stay behind | Nothing is saved before it is sent. If the address was changed while editing, the old invitation is cancelled | | choice | `pages/userInvitation` |
| 4 | "Cancel", a link and the button "Back" of the browser leave the wizard in different ways, some without a question | One question for all of them, if something was entered. The same on the profile | Nothing gets lost by accident | fix | `useLeaveGuard.js` |
| 5 | The form of a role shows options that do not fit its permission level as inactive | They are not shown | | choice | `useUserGroupForm.js` |
| 6 | The box for access to the settings is inactive in the only role that gives it to the manager who edits it | The API refuses what would lock a manager out, and the form shows the message | It also holds for the other ways to lose the access | choice | `SaveUserGroup`, `SelfLockout` |
| 8 | Two boxes for each kind of notification, "enable" and "do not send me an email" | One choice: off, notification, email, both, as far as the kind has them | The boxes contradicted each other | choice, please review | `useProfileForms.js` |
| 11 | The profile without a journal, `/index/user/profile` | Leads to a journal of the user | The editorial application always runs in a journal | choice | `ProfileRedirectController` |
| 12 | An ORCID iD that is not confirmed cannot be deleted from the profile, and deleting one loses what was typed in the tab (U04 A13, A19) | Both can be deleted, and the form stays as it is | | fix | `ProfileIdentity.vue` |
| 13 | After the name of a role changed, the list of users shows the old one until the page is loaded again (U54 A14) | The lists of users and invitations are loaded again | | fix | `AccessSettingsPage.vue` |
| 14 | Tab does nothing in an open "…" menu (U53 A22) | It closes the menu. The next one goes on from the button | | fix | `DropdownActions.vue` |
| 15 | A new account is made in two steps, with the roles in the second | One form with everything | | choice | `useUserAccountForm.js` |

## Site administration

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The administration opens after the password was typed on a page of its own | The same, in the page. If the password is needed later, `useFetch()` asks for it in a dialog and sends the request again. Requests that need it at the same time share one question, and "Cancel" leaves everything as it was. The old address `admin/confirmAccess` leads to the administration | Holds for every screen, and nothing that was typed gets lost | choice | `usePasswordConfirmation.js`, `ConfirmAccessPage` |
| 2 | The settings wizard is a page of the site | It is a page of the journal, `/{journal}/management/settings/wizard`. The old address leads there | Everything in it belongs to the journal | choice | `ContextWizardPage` |
| 3 | The path of a journal can be changed in the wizard, which then works with the old one | The page is loaded again at the new address | | fix | `ContextTab` |
| 4 | The list of journals has no search | All journals are in one list with a search in the browser. While searching the order cannot be changed | The order needs all of them | choice | `HostedContextManager` |
| 5 | Deleting a journal can end at the time limit of the server | It is done in the background. Until then the journal is offline and marked, and has no actions | | fix | `HostedContextManager` |
| 6 | The form for a journal does not mark the country as required, the masthead does | Both do, and the API wants it | | fix | `contextForm.js` |
| 7 | With a single journal, the site settings have only the tabs that are not about pages of the site | The same: security, languages, bulk emails, statistics, ORCID and plugins | Kept | choice | `siteTabs.js` |
| 8 | "Clear Data Caches" and "Clear Template Cache" | One button "Delete Caches" | The API clears both, and nobody knew which one was needed | choice | `AdminPage` |
| 9 | "Clear Scheduled Task Execution Logs", and files with the logs to download | System Information shows when each task ran last, when it runs next and its last error | There are no such files any more | choice | `SystemInformationPage` |
| 12 | Failed jobs can only be deleted one by one | Also all at once, after a question | | choice | `FailedJobManager` |
| 13 | The list of waiting jobs is empty if the queue is not in the database | It says so | | fix | `JobManager` |
| 14 | A chosen block of the sidebar that is not installed any more vanishes with the next save | It is shown as missing, and stays until somebody takes it away | A plugin may only be switched off for a while | choice | `addSidebarField.js` |
| 15 | An announcement of the site offers to tell the readers | Only in a journal | The site has no readers who could have agreed to it | choice, please review | `announcementForm.js` |
| 16 | The language of the administration is chosen by an address that then is that of the page | The address is only used to choose it, and the page goes on without it | Links stay the same for everybody | choice | `EditorialController::site()` |
| 17 | With one journal the site settings hide the tabs about pages of the site, also if that journal is not open to readers and the home page of the site is (U60 A10) | They are hidden only if the address of the site leads to that one journal. With several journals all tabs are there | An administrator prepares the site before its journals are open | choice, please review | `siteTabs.js` |
| 18 | The form of a new journal wants its name in the main language of the site, also if another is chosen for the journal (U59 A14) | In the language that is chosen. The form changes to it | | fix | `contextForm.js` |
| 19 | "Jump to next error" always goes to the first error (U59 A6) | It goes through all of them in the order of the form | | fix | `FormErrors.vue` |
| 483 | A page of a journal asked for at the site, such as `/index/about`, leads to the login or to "You cannot call this operation without a context". The administration asked for at a journal, `/{journal}/admin`, says "Access denied." | 404 for everybody | There is no such page, whoever asks | choice | `routes/web` |
| 484 | The version history has columns for "Major", "Minor", "Revision" and "Build". The lists of jobs show the connection | The version is one column. The connection is in the details of a job | The columns repeat the first one. Nearly every site has one connection | choice | `SystemInformationPage`, `JobManager`, `FailedJobManager` |

## Dashboards and workflow page

- "Active submissions" of an author includes drafts, as before. Their number in the menu includes them too.
- The page number, the sorting, the filters and the search are in the address, so that reload, back and links work. The panel with a submission is an entry of its own in the history.
- The search in the menu shows its results as "Search Results" in all submissions the editor can see. Emptying it leads back to the view before.
- Somebody without access to a list gets a page that says so, not a redirect to another list.
- Without a page in the address one starts at the list with work: editors, then reviewers, then authors.
- "Submit revisions" is asked of an author only until revisions are submitted. It stayed afterwards.
- Cancelling the question before deleting drafts keeps the choice.
- A decision that is not possible now is shown disabled with the reason of the API, instead of failing on the page after it.
- "Request Revisions" and "Resubmit for Review" are one button that asks which one.
- "Schedule for Publication" is there only for those who may publish, and not when the version is published, the submission declined or still a draft. On the page "Production" only once the submission has reached that stage.
- An address without `workflowMenuKey` opens where the work is: the present stage or round, the publication if it is scheduled or published. A key that is not in the menu does the same.
- The entry "Review" with rounds below it only opens and closes them.
- The upload button of the author is only in the present round.
- A submission that does not exist or may not be seen says so and closes the panel.
- Old addresses (`/workflow/index/12/5`) open the stage they name.
- In a window narrower than 640 px the menu stands above the page, and the panel with a submission takes the whole width and scrolls as one, so that everything can be reached at 400 % zoom.

## Files, people, discussions and decisions of a submission

Files
- A new file is saved at the end of the second step of the wizard. Until then one can go back and nothing is left behind when the window is closed.
- If a file has a name like one that is there, the wizard asks whether it is a new version of it.
- "Upload/Select Files" shows the files that are in the list as chosen for good. Others that are chosen are copied into it.
- Buttons follow `meta.canAddTo` of the list and `can` of the file, so nobody is offered what the API refuses.
- Files that belong to a file (pictures of an HTML galley) can be added in the wizard and later with "Update File Details".

Activity and notes
- An email that could not be delivered is marked in the log. Changes of metadata can be opened, with the text before and after.
- A file that was deleted has no download in the log any more.
- An empty note is refused. Who manages the participants can delete every note, others their own.

- The history has pages of 30 lines and reads the emails one by one, when they are opened. It loads again after a note was added.
- A tall note is cut, with "Read More".

Participants
- The message to somebody who is assigned is optional, but needs a title and a text if there is one. The templates for discussions of the stage are offered.
- The search for people shows how many submissions they work on, and warns of somebody who reviews this one anonymously.
- "Notify" is not offered for oneself and for accounts that are switched off.
- "Login As" opens the same submission as the other person sees it.

Tasks and discussions
- The box "Completed" or "Close this discussion" and a new message in the window of a discussion are saved together with "Save".
- A template asks only if something was written that it would replace. It does not choose participants.
- An editor, or whoever wrote it, can delete a message.

Files with a message
- One window with a tab for each source (computer, submission, libraries) in place of windows inside of windows. All messages use it: assigning, notifying, discussions, emails.

Library
- Whoever sees the library of a submission can add to it. That of the journal opens in a window of its own, for everybody who sees the first, and is changed by managers.

Decisions
- An amount always has two decimals, "100.00 USD", as everywhere else.
- Skipping an email keeps what was written, in case it is wanted after all. It went back to the template before.
- What is missing in the letters is said before anything is sent. The page of an error is one click away, and the message goes away with the first change.
- Section editors can use "Find Template" too. It was offered and then refused.
- A decision that is not possible any more, e.g. because somebody else was faster, says so when the page is opened, not after the letters are written.
- Leaving the page by the menu or the button of the browser asks too, if something was changed.
- Files are copied together with the decision, in one request. The decision could be recorded without its files before.
- All files reviewers attached can be sent with a letter, as "Reviewer Files" among the files of the submission.

## Review

Reviewers on the workflow page
- Creating a reviewer and enrolling a user make somebody a reviewer first. The request with its letter follows on the same form as for everybody else, so there is one form to ask instead of three.
- The filters by ranges of numbers can have a beginning, an end or both. Some of them did nothing.
- A request that was sent again shows until when to answer.
- A recommendation that was switched off is refused with "Must select a recommendation associated with journal". The old sentence spoke of an ID and a "Context".
- "Log Response" is saved with "Save", like other forms, not with "OK".
- An editor who modifies a review does not change the comment that is only for the editors.
- The list of prepared messages is only there if there is more than one.
- "Modify Review" is opened from the details of the review and lies over them, so it does not repeat the date, the recommendation and the menu for downloads.
- An unanswered question or declaration is shown as "—".
- An author's suggestion leads to the form to create, enroll or ask this person, whatever is needed.

Author's response to the reviews
- The editors ask for it in a panel instead of a page of its own. The address `reviewResponse/requestAuthorResponse` is gone.
- All authors who are assigned and whose account is not disabled are listed, but only the row of who answered has actions. That one stays, whatever becomes of the account.
- The author sees the response in all of its languages.

The page of the reviewer
- "I do not have any competing interests" is chosen beforehand, as before. An editor who modifies a review sees if nobody has answered.
- The policy about competing interests stands on the page instead of in a window.
- A letter can be written in every language in which the journal has forms, so declining also asks for language (if there are several) and subject.
- `?step=2` in the address opens a step that was reached already.
- The browser names the list "My Assignments as Reviewer", so that it differs from the other lists.
- One agrees to the use of data to accept a request, not to decline it.
- Steps that are not open yet can be seen, but not chosen, also with the keyboard. Going between the steps keeps what was typed, leaving the page asks.
- What is missing in a review is said next to the question. "Save for Later" saves with gaps.
- A submitted review can be read again, all of it, but not changed. If the submission went on without it, the page says so.
- After declining one comes to the list of the own assignments. The page of a declined request says only that, and when.
- "Previous Reviews" are those that were submitted.
- An empty review can be submitted, as before. The text says "should" instead of "must" (pkp-lib#11418).

## Publication and submission wizard

Parts of a version
- What somebody cannot change is shown as text, not as a form that is switched off.
- Contributors, references, data citations, funders, galleys and media files are tables with a menu in each row, all made alike. "Order" and the forms in side panels are the same everywhere.
- The type of a contributor (person, organization, anonymous) decides which fields there are. Changing it empties those that are not there any more.
- A new credit role takes the first one that is still free.
- Asking a contributor for an ORCID iD, or removing it, is in the menu of the row. It was a field in the form that did not belong to what the form saves.
- "Expand All" of the references is above the table, beside "Reprocess all references", not the heading of a column.
- The form of a reference has all fields, whatever its type is.
- While references are looked up the page shows how far it is, and loads them again every few seconds.
- A galley and its file, or its link, are in one form. It was a form and then a wizard for the file.
- Pictures and styles of an HTML galley are in a window of their own ("Dependent files").
- The JATS made from the metadata is shown and can be downloaded until somebody uploads another one.
- The menu for the publication fee is there only if the journal has a fee and a way to pay it. Asking for the fee lets one choose until when.

Versions
- "Create New Version" is one dialog. Before publishing, details are asked for if there is no stage or no choice about the issue yet, and if the version has a date already.
- What prevents publishing and what is only a warning are said apart, before the button.
- Changing the language of a submission asks for the texts that are required in the new one, and for no others.

Body text
- "Send to Text Editor" is offered to everybody who can write the text of a version, not to managers only, and only if there is a version that is not published or they can create one. The API says so: `SubmissionPolicy::sendToEditor()`. A version without a stage gets one when it is published, not here.
- Who cannot change the text can read it.
- The text of a new version uses its own copies of the pictures, not those of the old one, which can be deleted.
- The citation styles are those of the journal that the editor can write. A new text is in IEEE, or in the first one if the journal does not have that.
- Leaving the tab, the panel or the page with unsaved text asks. "Escape" in the text does not close the panel.
- MathJax and the fonts for the PDF are copied beside the build, because they load their parts by name. Together with the converter for docx (58 MB, loaded only when needed) `public/build` has about 130 MB.

Submission wizard
- The step is in the address, so that reload, back and links work. "Save for Later" comes back to the furthest step that was reached, as before.
- What is typed is saved by itself. Without a connection it is kept in the browser and offered again.
- Title, section and language are sent at once when a submission is started.
- A section that was closed in the meantime does not block the page. The review says so, with "Change".
- Fields in other languages are shown only where there are other languages.
- Suggestions of reviewers are a table. They were cards.
- Files without a component are asked for one, in the list and again in the review.
- Plugins can add steps, but only before the review. A step that is gone, because its plugin was switched off or it is not for the section, leaves the draft as it is; the author goes on at the first step (`WizardSteps`).

## Issues, DOIs, statistics, payments and tools

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Issues are two grids without a search, with a new window for each part | One page with a tab for future and back issues, a search and pages. An issue is one panel with tabs: contents, data, galleys, identifiers, access. Creating one closes the form |  | choice | `IssueManager` |
| 2 | Volume, number, year and title each have a box beside them that says whether they are shown | One list of the parts that are shown. What is ticked has to be filled in, the message stands at its field | Four boxes with the same label | choice | `issueParts.js` |
| 3 | Publishing an issue always makes it the current one | The form asks, and it is ticked. It also asks about the email to readers | An old issue that is added later is not the current one | fix | `publishIssueForm.js` |
| 4 | Articles are dragged, also into another section, where they jump back | They are moved with buttons within their section. The section is changed in the publication | Works with the keyboard | choice | `IssueContentsManager` |
| 5 | The order of issues is changed for the page that is shown | The order is that of all issues. "Order by Date" takes it back |  | fix | `issueManagerStore` |
| 6 | The language of an issue galley can be any | Only one that the journal takes submissions in. One that is stored stays |  | fix | `issueGalleyForm.js` |
| 7 | The access tab is there only in journals with subscriptions, identifiers only with a plugin | The same. The API says it in `can.setAccess` and `requirements` | Kept | choice | `IssueResource` |
| 8 | The DOI page mixes submissions that nobody accepted yet with the published ones | They have a filter of their own, "Not accepted yet". Otherwise the list has what is accepted or has a DOI. What was declined without one is in neither | These DOIs cannot be deposited yet | choice | `DoiList` |
| 9 | All DOIs of an item are saved together, and one wrong DOI is reported in a window | Each is saved on its own, and the message stands at its field |  | fix | `useDoiEditing` |
| 10 | When some of many deposits are refused, a window has a list of numbers | It has the titles. The status of an item is that of its DOI that needs attention most |  | fix | `DoiManager` |
| 11 | Dates and filters of the statistics are lost when the page is left | They are in the address, with search, order and page | Can be sent to a colleague | fix | `useStatisticsPeriod`, `useSubmissionFilters` |
| 12 | The choice of dates cannot be closed with the keyboard, and needs both dates | Escape closes it and the focus goes back. One date is enough |  | fix | `DateRange` |
| 13 | Daily and monthly views can be chosen for any time | Daily up to 91 days, monthly from 32 days on. The other button is off | A line with thousands of points, or with one, says nothing | choice | `statisticsPeriod.js` |
| 14 | The editorial activity cannot be downloaded | It can, as a table |  | choice | `EditorialStatisticsPage` |
| 15 | The form of the COUNTER reports has text fields for the months | Months that have data are chosen from a list. A wrong range is said at the field |  | fix | `counterReportForm.js` |
| 17 | Reports are only for those who see the statistics | Who manages subscriptions has the entry in the menu too, with the report of the subscriptions | The rest of the statistics stays closed for them | fix | `menu.js`, `ReportsPage` |
| 18 | Subscriptions are searched by one field that is chosen before | The search looks at the names, addresses, numbers and notes at once. Filters for the status and the type |  | choice | `SubscriptionManager` |
| 19 | The form of a subscription has a grid of all users, and dates also for types that never end | A user is found by name, username or email. Dates are asked for only when the type ends |  | choice | `subscriptionForm.js` |
| 20 | A subscription that is over still says "Active" | It says "Expired". The stored status stays |  | fix | `SubscriptionManagerCellStatus` |
| 21 | Whether a type is for readers or institutions can never be changed | It can as long as nobody has a subscription of the type | A mistake can be corrected | choice | `subscriptionTypeForm.js` |
| 22 | Requests for payments that nobody paid yet are not to be seen | A tab "Open Payments", where a manager marks as paid what arrived in the bank account, or deletes the request |  | choice | `PaymentManager` |
| 23 | The field "Association Membership" among the fees | It is not there | Nothing on the screens offered to pay it, only an address that had to be typed | choice, please review | `feesForm.js` |
| 24 | Every tool for import and export has pages of its own | One page for all: a tab for each thing that a tool can do, made from what its plugin says about it, and one with the results | A plugin needs no code for the browser | choice | `ToolPage` |
| 30 | An import that nobody works on stays "Waiting" without a word | After three minutes it says that the queue may be busy or not running, and whom to tell | Whoever waits cannot see the server | fix | `isOverdue` in `ToolRunResource` |
| 26 | The list to export from has one page, what is chosen is forgotten when it is searched | What is chosen stays while the list is searched, and everything can be exported at once |  | fix | `FieldToolChoices` |
| 28 | The list to export from can be filtered by several stages at once, and by any number of days without activity | One stage, one section or role, and 30, 60, 90 or 180 days. What is chosen stays when the filter is changed, so several can still be exported together. Published articles have a filter of their own (U63 A10) | The same selects as above other lists | choice | `Choices::filters()`, `FieldToolChoices` |
| 29 | Messages of an import are in the language of the interface | The same, although it runs later. Before this it was that of the journal for people who had chosen none in their profile |  | fix | `ToolRun::locale()` |

## The check of all screens

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The third stage is "Copyediting" in some places and "Editorial" in others | "Copyediting" everywhere, from the API | One name for one thing | fix | `WorkflowStage::label()` |
| 2 | A refusal of the API is in English, whatever language is chosen | In the language of the user | | fix | `ProblemDetails` |
| 5 | The list of issues for an article ends after the first hundred | It has all | | fix | `issueFields.js` |
| 6 | A click on the label of a rich text field does nothing, and all these fields have the same name for screen readers | It goes into the field, which has the name of its label | | fix | `FieldRichTextarea` |
| 7 | "Insert Content" shows the HTML of a text, and a "(" in its search stops the window | It shows plain text, any character can be searched | | fix | `InsertContent` |
| 8 | The globe that shows how many languages of a field are filled in is hidden from screen readers, but gets the focus | It has the name that is shown beside it | | fix | `MultilingualProgress` |
| 9 | Storybook needs jQuery, constants and files that are copied into `public` while it is built | It has the files of the application at the same addresses, and nothing from outside | The build failed now and then | choice | `.storybook/main.js` |
| 10 | "Bold" after a space sends the next letters to the start of a rich text field (U40 A25) | The text goes on where the cursor is | What was typed was put into the editor again after each key | fix | `FieldRichTextarea` |
| 11 | "Jump to next error" scrolls, but the cursor stays on the button (U42 A27) | It goes into the field | | fix | `Form.vue` |
| 12 | A message about one row of a table is shown for the whole field, as "[object Object]", or not at all (U41 A7) | Beside the box that it is about, and read out with it (U42 A24) | | fix | `sortErrors()`, `useField` |
| 13 | After the type of a contributor changed, "This field is required." stays at fields that are optional now (U41 A34) | It goes. This holds for all fields that are required on a condition | | fix | `errorsAfterChange()` |
| 14 | An institution that was typed and not added is lost without a word (U41 A8) | The form is not saved and says so. A field says it with its prop `unfinished` | | fix | `FieldAffiliations`, `Form.vue` |
| 15 | In the search for organisations the typed text looks like a result, and is chosen when the field is left or the registry fails (U43 A6, A16) | "Use … as typed, without a ROR record", and only if it is chosen. The search works again after an error (U41 A11) | A funder without its ROR id was saved unnoticed | fix | `FieldAffiliationsRorAutoSuggest`, `Autosuggest` |
| 16 | The ID column of media files shows the number of a pair for some, and of a stored file for others (U47 A2) | The number of each file. Those that belong together share a cell | | fix | `MediaFileManager` |
| 17 | On a phone the wide tables and forms of the settings, payments and statistics push the page out of the window | The page stays as wide as the window. A table scrolls by itself | | fix | `Table.vue`, `FieldFrame` |
| 18 | A small change, e.g. of one discussion, loads most lists of the workflow page again | Only the list that shows it, and what depends on it. Several files added at once load the list once | Fewer requests | fix | `onceChanged()` of `FileManager`, `DiscussionManager` |
| 20 | While a second search runs, the end of the first one takes the sign for loading away | It stays until the last one is done | | fix | `useFetch()` |
| 21 | When the registry of ROR does not answer, a window says so after each letter that is typed | A line below the field says it, and that the name can be typed | | fix | `FieldAffiliationsRorAutoSuggest` |
| 22 | After a first submission the menu has no "My Submissions as Author" until the page is loaded again, and after publishing an issue it has the old numbers | Both are up to date | | fix | `SubmissionStartPage`, `issueManagerStore` |
| 23 | The last question before publishing is a side window, left with "Close" | A dialog with the same title, left with "Cancel" | It asks something | choice | `publicationActions.js` |
| 24 | The end of the wizard shows "For the Editors" for each language, also without anything in it | Only for languages with something to read | An empty box says nothing | choice | `useSubmissionWizardConfig.js` |
| 25 | A date of which only a part is there, e.g. without the year, is saved as no date | The form says so and is not saved | The date that was there would be lost without a word | fix | `FieldDate` |
| 26 | Some refusals of the server, e.g. to delete a section, are a notice that disappears after some seconds | All that do not belong to a field are a window "Error" with the reason, left with "OK" | One way for all, and nobody misses the reason | choice | `useFetch()` |
| 495 | The tasks have no box that selects all. "Mark New", "Mark Read" and "Delete" can be pressed without a selection and do nothing. Whoever works in several places reads the acronym below the sentence | There is one. Without a selection the buttons are off. The full name stands above | Buttons that do nothing are a riddle | better | `NotificationCenterModal` |
| 496 | The history of a task has a column "Download" | It is in the menu of the row, as in the history of the submission | One list for both | choice | `DiscussionHistoryModal` |
| 497 | The settings of the notifications begin with a text on ticking boxes | They are lists to choose from, so the text says that | | choice | `profilePageStore.js` |
| 499 | In older forms a message about a mistake takes the place of the help below the field, in the others it stands beside it | It stands beside it everywhere | The help often says how to put it right | better | `FieldFrame` |
| 501 | The API answers a request without a login with "You are not authorized to access the requested resource." (401) | "Login required." | It says what to do | better | `ProblemDetails` |
| 506 | The older forms say below the fields that an asterisk marks those that are required, the newer ones do not | None says it. Each of these fields says "Required" to screen readers, and what is missing is named below the form | As in the newer forms | choice, please review | `FormPage`, `FieldHeading` |
| 507 | Names of windows and small texts: "Edit" for a role, whose level is there but greyed; "View Document Library"; "No items found." without announcements; "No" in the question before one is deleted. "Announcements" is in the menu only after the page was loaded again | "Edit this user group", and only the level that it has; "Publisher Library"; "No announcements have been created."; "Cancel". The menu has it at once | A window says what it is about | better | `lib/ui-library/src/managers` |
| 510 | Below the older lists "1 - 2 of 2 items", below the newer ones "Showing 1 to 2 of 2". Below an empty one "0 - 0 of 0 items". A date that is not there is "---" | The second one everywhere, and nothing below an empty list, which says that nothing is there. "—" for such a date | All lists are of the newer kind | choice | `TablePagination` |
