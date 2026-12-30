# Decisions about behaviour

The old application has places where the rules contradict each other, where the
interface and the server disagree, or where something is plainly broken. Each
such place needed a decision. They are written down here so that people who know
the workflow can review them. Nothing here is final.

This copy is a selection: some entries, the study of the old application and a few numbers in between are left out.

One file per area. Every entry has:

| Part | |
|---|---|
| Before | what the old application did, with the finding in the study or spec |
| Now | what the new one does |
| Why | in a sentence |
| Status | **fix** (a clear defect) or **choice** (another answer is possible). **Please review** marks those that matter most |

Changing a decision should be a small edit: the entry names the class that holds
the rule. A new one gets the next free number of its file.

## Please review

The most important first. The link leads to the table with the number.

### Permissions

- The last author cannot be removed ([workflow 22](workflow.md#participants))
- Editors see the draft of a review ([review 29](review.md#reading-and-confirming-reviews))
- A permission of its own for institutions ([business 111](business.md#payments-and-subscriptions))

### Data that is kept, deleted or sent

- The native XML carries the fields of plugins ([interop P11](interop.md#plugin-platform))
- Emptying a text of an email switches it off in this language ([mail 13](mail.md#templates))
- Resetting permissions runs in the background, and other versions lose what was typed ([publications 21](publications.md#metadata))
- Default texts follow a new name or address of the journal ([install 13](install.md#journals))
- A new main language is filled with default texts ([install 27](install.md#languages))
- "Multimedia" is a dependent file only, in new journals ([install 19](install.md#journals))
- Settings of payments that nothing read are not in the form any more ([business 119](business.md#payments-and-subscriptions))
- Static pages become custom pages of the menus ([site 20](site.md#issues-categories-search-announcements-texts))

### Submission, review and publishing

- Drafts can be submitted after the journal has closed submissions ([publications 11](publications.md#starting-and-submitting))
- A section that was closed stops submitting, not writing ([publications 68](publications.md#starting-and-submitting))
- Who can only recommend takes part in the discussion about it ([workflow 5](workflow.md#editorial-decisions))
- The tasks "Request Copyedit" and "Ready for Production" end by themselves ([workflow 28](workflow.md#participants))
- An email of its own for going back from Copyediting to Submission ([workflow 75](workflow.md#editorial-decisions))
- Competing interests have to be explained ([review 53](review.md#after-the-comparison-with-the-feature-specs))
- Authors see their suggestions of reviewers after submitting ([review 54](review.md#after-the-comparison-with-the-feature-specs))
- Unpublishing an issue leaves articles online that were published before it ([content 4](content.md#issues))
- Single articles can be opened to all, also without an issue ([business 118](business.md#payments-and-subscriptions))
- DOIs can be switched on without a prefix ([business 99](business.md#dois))

### What readers and other systems see

- The home page shows the latest articles as long as there is no current issue ([site 43](site.md#themes-layout-menus-home-page))
- The pages "Error" and "Page not found" ([site 48](site.md#themes-layout-menus-home-page))
- The homepage image is only on the home page ([site 7](site.md#themes-layout-menus-home-page))
- A journal that does not publish here says so ([site 24](site.md#themes-layout-menus-home-page))
- The path of a category in another letter case leads to it ([site 24](site.md#issues-categories-search-announcements-texts))
- An old version has its own title ([site 4](site.md#articles))
- The heading tells that a version is a correction or a retraction ([publications 64](publications.md#versions-and-publishing))
- Data citations are below the references ([publications 59](publications.md#the-check-against-the-specs))
- There is no viewer for XML galleys ([site 18](site.md#articles))
- The citation style of ABNT follows the present norm ([site 33](site.md#articles))
- The numbers of use can be hidden ([site 37](site.md#articles))
- Page, citation and tags have the date of the version ([site 20](site.md#machines-oai-pmh-feeds-sitemap-archives-old-addresses))
- The page about subscriptions does not need payments ([site 1](site.md#subscriptions-payments-accounts-orcid))
- A section is one set of OAI-PMH, in the main language ([business 104](business.md#oai-pmh))
- Articles without an issue are in no manifest for LOCKSS ([site 12](site.md#machines-oai-pmh-feeds-sitemap-archives-old-addresses))
- The tags for Dublin Core and Google Scholar are always there ([site 19](site.md#machines-oai-pmh-feeds-sitemap-archives-old-addresses))
- The preferred public name is used everywhere ([accounts 48](accounts.md#the-own-account))
- An announcement can be read on the day on which it expires ([content 21](content.md#announcements-and-highlights))
- Names of regions are in English ([business 110](business.md#statistics))

### Settings, screens and operation

- Notifications of plugins are among the preferences ([interop P9](interop.md#plugin-platform))
- The support contact is optional ([install 32](install.md#settings))
- The description of the API is written by a command, no page shows it ([core 49](core.md#signing-in-addresses-uploads))
- The names of dates and of what is yes or no in the API follow one rule, except settings ([core 50, 51](core.md#signing-in-addresses-uploads))
- When "Payments" is in the menu ([business 112](business.md#payments-and-subscriptions))
- No tab for the PKP Preservation Network ([ui 3](ui.md#workflow-and-distribution-settings-emails-comments))
- No plugin gallery ([ui 2](ui.md#journal-and-website-settings-announcements-institutions))
- One choice for each kind of notification ([ui 8](ui.md#people))
- Announcements of the site are not sent to readers ([ui 15](ui.md#site-administration))
- When the settings of the site have the tabs about its pages ([ui 17](ui.md#site-administration))
- No fee "Association Membership" ([ui 23](ui.md#issues-dois-statistics-payments-and-tools))
