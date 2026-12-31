# Decisions: accounts

Signing in is in `Pkp\Core\Http\Controllers\Auth`, what happens to accounts in `Pkp\Core\Actions\Accounts`, invitations in `Pkp\Core\Invitations` and `Pkp\Core\Actions\Invitations`. Who may do what is in `UserPolicy`, `UserGroupPolicy` and `InvitationPolicy`.

## Signing in and passwords

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 15 | Saving after the session has ended shows an error of the server | A dialog says so and offers to load the page again. What was entered can still be copied. The status is 401 without a session, and 419 (before: 403) if somebody has signed in again elsewhere | | fix | `modalStore.js` |
| 17 | A dead link to reset a password shows the form, and the refusal comes after it was filled in | The page says it at once, with a link to ask for another one | | fix | `PasswordResetController` |
| 485 | "Reset Password" and "Change Password" ask before they are left when something was typed. An empty box has its message below it after "Save" | They are left without a question. The browser itself says which box is empty, as on Login and Register | A new password is typed again in a moment. One way for all pages without JavaScript | choice | `views/auth` |
| 505 | After a new password there is a page that says so, with a link to "Login". Where a registration waits for the email there is no such link. Whoever works as somebody else finds "Logout as" twice in the menu, and the button of the menu has both usernames | The form to sign in, with the sentence above it. "Login" is there for those who have opened the link elsewhere. "Logout as" is there once. The button says "You are currently logged in as {username}" | One step less, and who does not see the two pictures hears it | better | `PasswordResetController`, `RegistrationController`, `TopNavActions.vue` |

## Registration

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 27 | On the form of the site the consent for each journal is always there | It appears when a role of that journal is ticked | It is only needed then | choice | `auth/register.blade.php` |

## The own account

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 47 | Giving back a role takes away the submissions or reviews that go on, without a word (U03 A6) | A question first. Nobody is kept from it | It cannot be undone alone, if the role is not open | fix | `isInUse` in `Me\RoleController` |
| 48 | The preferred public name is used in some places and not in others | `User::name()` uses it everywhere, also in lists and emails, in exactly the language it was written for. In others it is given and family name | One name for one person | choice, please review | `User::name()` |
| 49 | `user/profile/{tab}` opens the tab, or "Identity" for some names | Leads to `user/profile#{tab}` | | fix | `routes/web/site/moved.php` |
| 498 | "Your changes have been saved." after every form. The message for a new API key is in the tab. A picture is stored as soon as it is chosen. "File extension error." for a wrong one, elsewhere "You can't upload files of this type.", always in English | "Saved" beside the button. The key and its message stand above the list. The picture is stored with "Save". "Files of this type can not be uploaded." | As in all other forms | choice | `pages/profile` |

## Users of a journal

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 68 | A merge can stop in the middle, leaves section assignments and interests behind, and loses present roles (05 10.4, U53 A15) | One transaction. Everything moves that names a user; a test compares the list with the foreign keys. Of two subscriptions to a journal the valid one stays | | fix | `MergeUsers` |
| 71 | A role that has not begun cannot be ended (U53 A19) | It is taken back | | fix | `EndRole` |
| 72 | The same role can be given twice | Refused | | fix | `AssignRole` |
| 73 | "Remove User" sends nothing (U53 A8) | One email for all roles that end, like "Remove Role" for one. None to accounts that are switched off | The person should know | fix | `EndRole::several()` |
| 74 | Who was removed stays in the list with an empty cell (U53 A3), and a role that is still to begin looks like a present one (U53 A18) | "No current role" and "(not begun yet)". A filter shows only people with a current role | | fix | `UserAccessManager` |
| 75 | The date of the last login is only in the grid of the administration | Also a column of the list | It tells who is still active | choice | `UserAccessManagerCellLastLogin.vue` |

## Roles (user groups)

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 83 | An abbreviation is required | Optional | It is hardly shown | choice | `UserGroup::fields()` |
| 84 | "Journal manager" has no stage, so nobody can be assigned to a submission with it (U54 A2) | All stages, in new journals and by the upgrade, if the role has none | Managers work in every stage | fix | `database/data/user_groups.php`, `give_managers_the_stages` |
| 85 | The question before a role is removed says that the assignments of its users are deleted, which never happens (U54 A4) | It says that nobody has had the role. Only then it can be removed | | fix | `settings.roles.removeText`, in English so far |

## Invitations

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 104 | A link for a second review ends the first one | Both work | | fix | `SendInvitation` |
| 108 | Invitations are drafts first, which are saved step by step | They are sent in one request | Drafts were lost every day (U06 A2) | choice | `InvitationController` |
| 109 | A replaced invitation gives "not found" (U06 A3) | "Invitation unavailable" | | fix | `OpenInvitation` |
| 110 | The state of an answered invitation is forgotten when it expires | The same | It holds personal data | choice | `Invitation::prunable()` |
| 113 | The email promises to name people on the masthead with roles that are not on it (U06 A11) | It speaks of the masthead only if the role is listed there | | fix | `InvitationToRoles::hasMasthead()` |
| 114 | The names of the roles are in the language of the journal, the rest in that of the inviter (U06 A20) | All in the language the inviter wrote in. Newcomers are still greeted by the name in the language of the journal | | fix | `SendAccountMails` |
| 115 | After accepting or declining an invitation, and at one that is over, "Login" is offered also to people who are signed in | They get "Continue" to their start page | | fix | `Auth/InvitationController::wayOn()` |
| 118 | The email with the link for a new password comes from the contact of the site, also if a journal was open | Asked for at a journal, it comes from the principal contact of the journal, like its other emails | It has the text of the journal, and whoever answers reaches somebody who knows them. Administrators, and accounts with a role in another journal too, get the email of the site | choice | `PasswordReset` |
