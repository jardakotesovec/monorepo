# API changes: accounts

`…` is `/api/v2/journals/{journal}`.

## Pages

They exist for the site (`/index/login`) and for every journal (`/{journal}/login`). Link to them with `Page::here('login')`.

| Old | New |
|---|---|
| `login`, `login/signIn` | `GET`, `POST login` |
| `login/lostPassword`, `login/requestResetPassword` | `GET`, `POST login/lostPassword` |
| `user/register` | the same, then `user/registered` |
| `user/activateUser/{username}` | `invitation/accept` |
| `invitation/accept?id=&key=` | the same; `POST` accepts |
| `invitation/decline?id=&key=`, `invitation/confirmDecline` | `GET`, `POST invitation/decline` |

## The own account

| Old | New |
|---|---|
| | `GET …/me`: `context.usualDateFormats`, the formats of dates by language that count where the journal has none |
| | `GET …/me`: `site.minPasswordLength`, and `context.privacyUrl`, null without a privacy statement |
| Profile: identity, contact, public | `GET`, `PATCH …/me/profile` |
| Preferred initials of the avatar | `preferredAvatarInitials` in `GET`, `PATCH …/me/profile`, two letters at most |
| Profile picture | `PUT …/me/profile/image` `{"uploadId"}`, `DELETE …/me/profile/image` |
| Profile: register with other journals | `GET …/me/roles/elsewhere`: open journals with their roles. Joining is `POST /api/v2/journals/{path}/me/roles` |
| Profile: password | `PUT …/me/password` `{"currentPassword", "password"}` |
| Profile: roles | `GET`, `POST …/me/roles` `{"userGroupId"}`, `DELETE …/me/roles/{userGroup}`. `isInUse`: submissions or reviews of the user go on with it, so ask before it is given back |
| Profile, for those whose first role is still to begin | `firstRoleDate` in `GET …/me/profile` |

A new token, and the administration of the site, also need a password that was entered lately. The answer is then 423:
ask for the password, `POST /api/v2/passwordConfirmation` `{"currentPassword"}` (204, or 422 if it is wrong), and send
the first request again. Signing in with the password counts, the link for reviewers does not.

## Users

| Old | New |
|---|---|
| `GET users` | `GET …/users?search=&roles[]=reviewer&userGroupIds[]=&roleStatus=current&isDisabled=false&sort=-name` |
| `GET users/{id}` | `GET …/users/{user}`. The roles of this journal are in `roles` |
| `PUT users/{id}/endRole/{groupId}` | `DELETE …/users/{user}/roles/{membership}` |
| `PUT users/{id}/masthead/{id}` | `PATCH …/users/{user}/roles/{membership}` `{"isOnMasthead"}` |
| User grid: add, edit | `POST …/users`, `PATCH …/users/{user}` |
| User grid: roles and masthead in the account form | `userGroupIds[]` and `mastheadUserGroupIds[]` in the same requests. `userGroupIds` are all present roles: what is missing ends, without an email |
| User grid: roles | `POST …/users/{user}/roles` `{"userGroupId", "startDate", "endDate", "isOnMasthead"}` |
| User grid: remove | `DELETE …/users/{user}/roles` |
| User grid: disable, enable | `POST …/users/{user}/disable` `{"reason"}`, `POST …/users/{user}/enable` |
| User grid: merge | `POST …/users/{user}/merge` `{"intoUserId"}`. `{user}` is deleted |
| User grid: email | `POST …/users/{user}/message` `{"message": {"subject", "body"}}` |
| User grid: suggest a username | `GET …/users/usernameSuggestion?givenName=&familyName=` |
| Editorial notes ("gossip") | `PUT …/users/{user}/editorialNotes` |
| `GET users/report` | `GET …/statistics/reports/users?userGroupIds[]=` |
| `GET users/reviewers` | `GET {submission}/reviewerCandidates`, see [review.md](review.md) |

Lists for the forms: `GET …/countries` (`[{code, name}]`, in the language of the request) and
`GET …/reviewingInterests?search=` (a list of words). The languages for names are in `site` of `GET …/me`.
That answer also has the `features` of the journal that decide what the pages offer (`bulkEmails`, `orcid`, `identifiers`, `structuredCitations`, `citationLookup`, `anonymityGuidelines`, `enrollmentMasthead`,
`enrollmentMastheadReviewers`), the date formats of the installation if the journal has none, and the `initials` of the `impersonator`.

## Roles

| Old | New |
|---|---|
| Roles grid | `POST …/userGroups`, `PATCH`, `DELETE …/userGroups/{userGroup}`. `role` is a word and set once |
| Roles grid: tick a stage | `PATCH …/userGroups/{userGroup}` `{"stages": ["review", "production"]}` |
| Site access: who cannot get a bulk email | `receivesBulkEmail` of a role |

## Invitations

| Old | New |
|---|---|
| `POST invitations/add/userRoleAssignment`, `PUT {id}/populate`, `PUT {id}/invite` | `POST …/invitations` `{"email" or "userId", "userGroups": [{"userGroupId", …}], "givenName", …, "message"}` |
| `GET invitations/userRoleAssignment` | `GET …/invitations` |
| `GET invitations/{id}` | `GET …/invitations/{invitation}` |
| Payload of an invitation | `givenName`, `familyName`, `affiliation` and `country` in the invitation: what was suggested for a new account |
| `PUT invitations/{id}/cancel` | `POST …/invitations/{invitation}/cancel` |
| `GET invitations/{id}/getMailable` | none, belongs to the emails |
