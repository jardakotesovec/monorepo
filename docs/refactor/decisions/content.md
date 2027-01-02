# Decisions: journal content

Issues, sections, categories, announcements, highlights, menus, institutions,
masthead and comments. "05" and "06" are the studies of
journal administration and the
public site.

## Issues

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Publishing makes the issue the current one, always | By default. `makeCurrent: false` leaves the current one, e.g. for an old issue that is added later | | choice | `PublishIssue` |
| 2 | Deleting an issue leaves its articles "published", but nowhere to be found (03 item 51) | They are unpublished first, with all that follows from it | | fix | `DeleteIssue` |
| 4 | Unpublishing takes down articles that were published ahead of the issue (03 item 50) | They stay online. The others wait for the issue again | They did not depend on it | choice, please review | `UnpublishIssue` |
| 5 | Unpublishing any issue leaves the journal without a current one (03 item 49) | Only if it was the current one. Then the newest published issue follows | | fix | `ReplaceCurrentIssue` |
| 6 | Readers can be told about an issue that they cannot open | 409 with the publishing mode "none" | | fix | `PublishIssue` |
| 7 | An issue lists every article with some version in it, but shows the current version (03 item 43) | Readers: those whose current version is in it. Editors: also those that go online with it, each with the version that is current then, even if a newer one is being prepared | Otherwise an article is in two tables of contents | choice | `Articles::online()`, `Articles::inIssues()` |
| 8 | An article that is removed from an issue is unpublished, but stays in the list of the issue (03 item 52) | It leaves the issue with all its versions | | fix | `RemoveFromIssue` |
| 9 | Saving the table of contents gives an issue its own order of sections, even if it is the usual one | Only if it differs. The order can be reset | The issue follows when the journal changes its order | choice | `ArrangeIssue` |
| 10 | Volume and year accept numbers that the database refuses | 1 to 32767 | A message instead of a server error | fix | `SaveIssueRequest` |
| 56 | "Create Issue" arrives with "Title" chosen for the name, and refuses an issue without one (U50 A1) | Volume, number and year are chosen | | fix | `issueParts.js` |
| 57 | The current issue drops to the end of "Back Issues" when they are ordered (U50 A23) | Issues without a place are first. Among those with the same place the current one is first, then the newest | | fix | `Issue::ordered()` |

## Sections and categories

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 13 | The last active section can be switched off through the API | 409 `last_active_section` | Nobody could submit | fix | `SaveSection` |
| 14 | Only managers read the sections through the API | Everybody who can submit, without inactive ones. The editors of a section are only in it for those who manage the settings | Whoever submits has to choose one | choice | `SectionPolicy`, `SectionController` |
| 15 | A category path can have "/", and then its page is 404 (06 R8) | New ones cannot | | fix | `SaveCategoryRequest` |
| 16 | Deleting a category deletes everything below it | The same | The interface says so | choice | `DeleteCategory` |
| 17 | The order of the articles chosen for a category has no effect (06 R12) | It has | | fix | `Articles::inCategory()` |
| 18 | An article is listed in a category that only an older version has (06 R12) | It is not | | fix | `Articles::inCategory()` |
| 19 | Articles of subcategories are not in the list of the category above | The same | As the spec leans (U16 A3). The page links to the subcategories | choice | `Articles::inCategory()` |
| 20 | A category image is stored twice, small and large | Once. Old small ones are deleted with it | Browsers scale | choice | `SaveCategory` |
| 50 | A category cannot be moved to another parent (U16 A4) | "Edit" has a list "Parent Category", without the category itself and those below it |  | choice | `CategoryManager`, `SaveCategoryRequest` |
| 51 | The message about a path speaks of letters and numbers only (U16 A9) | It names all signs that are allowed |  | fix | `grid.category.path.format` |
| 59 | Editors do not see all sections on "Submissions" | They see the inactive ones and those for editors, readers do not | They need the policies | choice | `AboutController::submissions()` |
| 60 | A section can say that its articles are not indexed, which nothing obeys (U17 A3) | There is no such option. What is stored stays | | fix | `sectionForm.js` |
| 61 | A long abbreviation of a section gives an error of the server (U17 A7) | 80 signs at most | | fix | `Section` |

## Announcements and highlights

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 21 | An announcement is gone at the beginning of the day on which it expires (05 item 71) | At the end of it | "Until this date" includes the date | choice, please review | `Announcement::active()` |
| 23 | Every new announcement makes a notification in the application, which is shown nowhere (U05 A17) | An email if the editor asks for it, as before. Nothing else | | choice | `SendAnnouncement` |
| 24 | The form for editing offers to send an email, but none is sent (U12 A9). The same at site level (U12 A18) | It is sent. The site has no such option | | fix | `SaveAnnouncementRequest` |
| 25 | Deleting a type deletes all its announcements (U12 A1) | They stay, without a type | | fix | `AnnouncementTypeController` |
| 27 | An image that is refused removes the one that was there (05 item 55) | The old one is deleted when the new one is saved | | fix | `PublicFiles::replace()` |
| 62 | An email about an announcement can be sent through the API while announcements are switched off | `422` | It would lead to a page that is not there | fix | `SaveAnnouncementRequest` |
| 65 | An order is refused with "The selected item is invalid" if something on the list was deleted in another tab (U11 A8) | 409 `list_changed` with a text that says it, and the list is loaded again. So are all lists that are put in order | | fix | `SaveOrder`, `ArrangeIssue` |
| 63 | Readers never see the type of an announcement (U12 A5) | It stands beside the date | What else is it for | fix | Eidos `announcement-date` |
| 522 | An announcement that is deleted before its emails are sent leaves failed jobs behind | The emails are not sent, and nothing is left | There is nothing to tell and nothing to repair | better | `TellReadersAboutAnnouncement` |

## Menus and pages

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 28 | The editor allows three levels, the website shows two (U08 A9) | Two levels, and an item once per level | Nothing is saved that nobody sees | choice | `SaveNavigationMenuRequest` |
| 29 | The site offers types that only journals have | Only those that lead somewhere | | fix | `NavigationMenuItemType::isForSite()` |
| 30 | A custom page can have the path of a page of the application and then never opens | Refused. Pages that have one keep it | | fix | `CustomPage::isTaken()` |
| 31 | "." in the path of a page gives 404 (06 R8) | It is allowed | | fix | `SaveNavigationMenuItemRequest` |
| 32 | "Dashboard" sends section editors to their profile (06 R13) | To their work, like everybody with a role | | fix | `Menu::dashboard()` |
| 35 | Any text can be the area of a menu | The areas of the theme, and the one the menu already has | Other areas are shown nowhere | choice | `SaveNavigationMenuRequest` |
| 53 | Custom blocks are a plugin that has to be switched on, and are listed by a name made from the first title (U09 A1, A4, A13, A15) | A tab "Custom Blocks" of the website, for the site too. They are listed by their present title, in any language that has one |  | fix | `CustomBlockManager`, `CustomBlock::title()` |
| 54 | A picture that is refused is ignored or stays in the text, and one that is too large gives an error of the server (U09 A16 to A18) | It is refused with the reason |  | fix | `PublicImageController`, `PublicImageRequest` |

## Institutions, contributor roles, masthead

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 37 | The ROR id has to be a full address | The id alone is completed | People copy it like that | choice | `SaveInstitutionRequest` |
| 38 | The last author role is kept, but two people can delete the last two | They cannot | | fix | `DeleteContributorRole` |
| 39 | The masthead is remembered for a year, so a role that begins or ends on a set day does not show (05 11.4) | It is looked up | | fix | `Masthead` |

## Comments of readers

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 42 | The task of the moderators stays after the comment is dealt with (06 C1) | It goes | | fix | `ModerateComment` |
| 43 | The writer of a hidden comment reads that it waits for approval (06 C1) | `status` is `hidden`. Comments hidden before this version still say `waiting` | `approvedByUserId` now means who decided last | choice | `UserComment::status()` |
| 46 | Site administrators hear of new comments only if they have a role in the journal | Managers do. Administrators can still moderate | | choice | `TellModerators` |
| 52 | Merging users loses who has approved a comment | The approval goes to the user who stays |  | fix | `MergeUsers` |
