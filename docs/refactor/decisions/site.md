# Decisions: public site

What readers see: `plugins/eidos`, `app/Website`, `app/Http/Controllers/Site`. By area. The numbers E… and R… are those
of study/06, section 20. "Please review" marks a choice that people will notice.

## Themes, layout, menus, home page

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | A theme is any plugin of the category; its parent is set in PHP | A theme is a plugin with a `Theme` as provider, its parent is in `plugin.json`. Eidos and the default theme have every page, others take from one of them what they lack (20.6, 1) | | choice | `Themes`, `Theme` |
| 2 | A journal with a theme that is not there gives an error | The usual theme is used, Eidos in OJS, and the setting stays (20.6, 2) | When the theme is installed again, all is as before | choice | `Themes::chosen()` |
| 3 | Options that depend on blocks are missing until the theme is saved once; saving flushes all views (E23) | The options come from the blocks that exist. Nothing is flushed | | fix | `EidosTheme::options()` |
| 4 | An empty choice of blocks or share options gives the defaults (E17) | Empty is empty | | fix | `PluginSettings` |
| 5 | A chosen block that no plugin offers any more prevents saving the sidebar (C6) | It is skipped and stays in the setting | The plugin may only be off for a while | fix | `Field::open()`, `Blocks` |
| 6 | Defaults of the advanced colours are white on light (E18) | They are those of the simple palette | | fix | `Palette` |
| 7 | Homepage image on all pages, and "Above" is ignored with the header in one line (E22) | Only on the home page, and "Above" works with all headers | The name of the setting says so | choice, please review | `Frame`, `header/image` |
| 9 | Menus open when the pointer is over them; without scripts not at all | They open by click, tap or key, with and without scripts. An item with entries below it only opens the menu, as before | One behaviour for all devices | choice | `menu/dropdowns`, `<details>` |
| 12 | Long texts are cut and need a script to be read | Without a script all is shown | | fix | `<x-reveal>` |
| 13 | Highlights and recent issues: a large library (Swiper) | A row that scrolls by itself, with buttons from a small script | 3.8 kB of script on a page instead of 150 | choice | `<x-carousel>` |
| 14 | No `<main>`, several languages of the page not marked, logo without a text (E15) | One `<main>`, links to skip to it, the logo has the name of the journal. A text that is in another language than the page has its `lang` and direction, so that an English sentence is right on an Arabic page too | | fix | `layout`, `header/name`, `Html::inLanguage()` |
| 15 | A site without a name gives an error; its home page shows no journals until the blocks are chosen (E16) | "Open Journal Systems" as name, and the journals first | | fix | `EidosTheme`, `SiteComposer` |
| 16 | A journal without its own privacy statement links to an empty page at the bottom | The link is there if there is a statement | | fix | `footer/index` |
| 17 | The language and OJS blocks, "Make a Submission", information, browse, subscription and feeds are plugins | They are part of the application and are still chosen and ordered in the settings of the website | Nobody switches off a block twice | choice | `app/Website/Blocks/Sidebar` |
| 220 | A block that was chosen while its plugin was off does not show | It stays hidden after the upgrade: it is taken off the list, where managers can choose it again. That goes for texts of their own too, if "Custom Block Manager" was off | There is no switch any more that would keep it back | choice | `take_blocks_away_that_were_off` |
| 18 | Custom blocks are found by their name; renaming one loses its place (C6) | They keep the key they got when they were made. Those of 3.6 are taken over | | fix | `CustomBlocks` |
| 19 | Volume, number, year and title of an issue are shown even if switched off for the issue, in some places | The switches count everywhere. If all are off, the text that identifies the issue elsewhere is shown | | fix | `<x-issue-identification>` |
| 20 | "More than -1 articles" in the search block, and a dead link in the text of the site (E26) | The number is rounded down, and there is none if the journal has ten articles or fewer. The link goes to the search | | fix | `SearchBlock` |
| 21 | Recent issues on the home page of the site do not say of which journal (E26) | They do | | fix | `RecentIssuesBlock` |
| 22 | Categories are in the order in which they were made | By title | There is no other order in the database | choice | `CategoryList` |
| 23 | "Latest Publications" has the button "Download" with the galleys | The same, with a padlock where the reader has no access | | choice | `LatestArticlesBlock`, `GalleyLinks::ofAnyJournal()` |
| 24 | A journal that does not publish here sends visitors to the login (R9) | A page that says so, 403. The home page is still there | Signing in does not help | choice, please review | `RequireContent` |
| 26 | `/index` and `/` are two addresses of the home page of the site | `/index` leads to `/`. A language has an address, `/index/fr_CA` | | choice | `HomeController` |
| 32 | The language of the page is the only one with an address in its head | `canonical` is the address in the language of the page, `hreflang` names the others, and `x-default` the one without a language | | choice | `HeadComposer` |
| 34 | The dots below the highlights do nothing and have no name (U11 A6) | Buttons "Show slide 1 of 3" that lead there |  | fix | `<x-carousel :dots>` |
| 36 | The privacy statement of the whole site counts on its page, but not for the menu and the footer | It counts everywhere |  | fix | `PrivacyStatement` |
| 37 | On pages of the site "Dashboard" shows a number and opens the profile (U08 A27) | It opens the profile. Only site administrators see a number, that of all their tasks ([log.md](log.md) 33) | Others have no tasks on pages of the site | choice | `Menu::dashboard()` |
| 39 | The footer of Eidos shows the whole text about the journal, however long (U76 A56), and no page links to "About this Publishing System" (U76 A8) | After 30 lines the text is folded. The link is at the bottom of the page |  | fix | `footer/index`, `footer/btm` |
| 40 | Highlights are entered, but Eidos shows none until its block is chosen (U76 A14) | The block is chosen from the start and comes first | Without highlights it shows nothing | fix | `EidosTheme` |
| 41 | The home page has no way from the current issue to the others (U76 A19) | "View All Issues" below the table of contents |  | fix | `IssueContentsBlock` |
| 42 | The list of journals has neither their pictures nor a link to the current issue (U76 A50) | Both, the link for a journal that has a current issue |  | fix | `JournalsBlock` |
| 43 | "Latest Publications" of the default theme lists articles outside of issues, by the date of submission (U10 OJS3) | The newest articles by the date of publication, in an issue or not. A journal without a current issue has this block by itself until something else is chosen (U10 OJS2) | That is what the name says, and a new journal shows its first articles | choice, please review | `EidosTheme` |
| 48 | "404 Not Found" on an empty page. Without access: "Error" and "The current role does not have access to this operation." (U08 rule 26) | The page without access has the same words. The other says in the look of the journal that there is nothing at the address, and links to the home page | Readers find their way back | choice, please review | `ErrorPage` |
| 49 | Many texts of Eidos exist only in English (U08 A7) | Where the application has the same text in all languages, Eidos uses it, e.g. "Archives" for "All Issues" and "Privacy Statement" for "Privacy Policy" | | choice | `plugins/eidos/lang` |
| 44 | A long date without a format of the journal is in the English order in all languages (U10 A13) | In the order that is usual in the language: "5 mars 2024" |  | fix | `DateFormats` |
| 45 | The text for readers links to the page about submissions for the privacy statement (U07 A9) | To the page with the statement, in new journals. Texts that are there stay as they are | They belong to the journal | fix | `default.contextSettings.forReaders` |
| 46 | The style sheet of the site is for the site and all of its journals (U60 Rule 21) | The same. It comes before that of the journal, which can change it | It was forgotten | same | `SiteComposer::styleSheets()` |
| 47 | Who signs in on the page of the site comes to the home page of the only journal, or of the one chosen for the redirect (U60 A8) | To the dashboard there, as when signing in at the journal | | fix | `StartPage`, `Site::landingContext()` |
| 50 | Themes are plugins with templates in the language of 3.x | Views are Blade. The default theme is ported and looks as it did; other themes have to be ported, and the upgrade names them | Two languages for templates are hard to keep up, and a theme that is only half run surprises its journal | choice | `packages/default-theme`, [themes.md](../themes.md#porting-a-theme-of-version-3) |
| 51 | A theme that throws closes the website | The website is shown with the usual theme. Broken variables are left out. The error is in the log | Readers are not to blame | fix | `Themes::make()`, `ActiveTheme` |
| 270 | A child theme reads the options of its parent where the parent has them, also what was chosen before with the parent itself | The same, until something else is chosen for the child, which is then stored with it. A value that is the usual one of the parent counts as not chosen, and a text in several languages is not taken over | A journal has its colour again when its theme is ported. The parent stays as it was if somebody only tries a child | same | `Themes::optionsOf()` |
| 420 | Each page loads eight or more files of scripts and styles of the theme, and its head is written by templates of the theme | The head is the same in all themes. Scripts and styles of the default theme are built, two files on most pages. Titles of the site name the site | | choice | `components/layout/head`, `vite.config.site.js` |
| 421 | `role="navigation"` on `<nav>`, `type="text/css"` and other attributes that say what the element says already | They are left out, everything else in the HTML is as before, so that styles of others fit | | same | `packages/default-theme/resources/views` |
| 422 | A link to another language goes to `user/setLocale`, which leads back | To the page in this language | It can be opened in a new tab, and search engines need no detour | better | `components/sidebar/language` |
| 423 | Names and hidden fields of forms are those of 3.6 | Those of this application. What the reader sees is the same | Forms go to our controllers | same | `components/form-errors`, `pages/*` |
| 424 | Pictures of the journal have `?2024-…` behind their address | A new picture has a new name | It can be kept by browsers for a long time | same | `PublicFiles` |
| 427 | Links to a page have `index`, or words that lead on, e.g. `about/index`, `management/settings/context#…` | The address itself | | better | `components/breadcrumbs`, `components/edit-link` |
| 428 | The comments of the default theme are drawn by Vue in the browser | They come with the page. A small script opens versions, menus and windows, and sends forms without loading the page again; without it they work too, but for reporting and deleting. Escape closes a window, and who closes it is where they were before | The theme needs neither Vue nor jQuery, and search engines read the comments | better | `components/comments`, `js/comments.js`, `ReaderComments::byVersion()` |
| 429 | The numbers of the chart are in a global variable `pkpUsageStats` | Beside the chart, in `data-months` and `data-downloads` | Two charts can be on a page | same | `components/usage-chart` |
| 431 | The number beside "Dashboard" counts unread tasks | All unread notifications, as the dashboard does. The default theme shows it beside the name, on small screens beside the entry below it. Whoever has no dashboard there sees no number, also no 0 | One number for one thing | choice | `SiteComposer`, `components/menu/link` |
| 432 | The site is offered options of the default theme that change nothing there, e.g. about statistics and the description of a journal | Only the font and the colour | | fix | `DefaultTheme::options()` |
| 433 | The button of the menu on phones says "Open Menu" in every language | A message that can be translated | | fix | `plugins.themes.default.openMenu` |
| 434 | An address that does not exist gives an empty page with "404 Not Found" | The page has the look of the journal, with a way back, also in the default theme | As 48 | better | `errors/page` |
| 435 | Errors of a form are a list above it, and the fields say nothing | The list too, with links to the fields, which name their error for screen readers. On the pages for signing in and for a lost password it stands above the form only, as in 3.6. What is missing has the words of 3.6, e.g. "A username is required.", in every theme | In a list "This field is required." says nothing | better | `components/form-errors`, `components/system` |
| 436 | A text in another language than the page is aligned to the side of its own language, e.g. English to the left on an Arabic page | It stays on the side of the page. The words keep their direction | Before, all of it had the direction of the page | same | `less/rtl.less` |
| 438 | The search has no field for authors, but an address with a name finds their articles | The same in the default theme. The name goes along when the form is sent again | | same | `components/search-form` |
| 441 | The line above a PDF or HTML shows the title without its subtitle | With it, in every theme, also in the title of the window | It is the title of the article | choice | `components/layout/galley`, `ArticleGalleyController` |
| 442 | An HTML galley without styles looks as the browser wants it | It has the font of the journal and lines that are not too long, also in the default theme | | better | `HtmlText::withStyles()` |
| 444 | "Latest Publications" of the default theme | As 3.6 there: only what is in no published issue, in pages. But by the date of publication, see 43. In Eidos see 43 | The two themes ask for it with `PageContents::$latestIsContinuous` | same | `LatestArticlesBlock` |
| 445 | The label with the facts about an article draws itself in the browser, from a file for each language. Competing interests are written into the list of authors | The label is part of the page, as `<details>`, and looks the same. Competing interests have a section of their own below the authors | It can be read without a script, and a plugin cannot change what a theme has written | same | `views-ojs/vendor/publication-facts-label` |
| 446 | The number of citing articles is fetched when the page is there | It comes with the page, and so does the list in the window | | same | `views-ojs/vendor/crossref/cited-by` |
| 447 | A price at the link to a file is written as it was typed, "PDF (CAD 12)" | With its cents, "PDF (CAD 12.00)", as everywhere else | One price has one look | fix | `components/galley-link`, `Price` |
| 448 | The page to pay by bank transfer has the name of the plugin as its title and leads to another page when the reader has paid | The default theme has the same page. After the button it stays, with a message and the instructions, which are still needed | | same | `views/payments/pay` |
| 449 | The files with a citation have the title with plus signs as their name | Lower case with "-", as other files of the application | "+" is a leftover of an address | fix | `packages/plugins/citation-styles` |
| 457 | In the default theme a cover without a description is a link without a name, the numbers of the pages stand inside the list of the latest articles, the highlights are no list for a screen reader, and only its colour shows a link in the block about subscriptions | The cover has the name of what it leads to, the numbers stand below the list, the highlights are items, and the link has a line below it | What axe calls serious. Only the line can be seen | better | `components/book-cover`, `components/issue-summary`, `highlights.js`, `less/sidebar.less` |
| 511 | The default theme shows neither the amendment notice of a version nor its summary of changes, though the form says that they appear publicly (U49 A5). Readers of a retracted article do not learn of it | Above the abstract, in all three applications: "Amendment Notice: Retraction" and the summary. Nothing for a new version without a summary | Eidos has it, and a correction has to be seen | fix, please review | `components/work/amendment` |
| 450 | The block with the links to the feeds is there in a journal that does not publish here | It is left out | Readers cannot open what the feeds list, see 24 | fix | `WebFeed\FeedBlock` |
| 451 | The page about submissions offers everybody who has signed in "view your pending submissions" | Only those who have a dashboard in this journal | The link leads anybody else to a page for others | fix | `AboutController` |
| 452 | Pages with forms, a list of results or a file can be found by search engines, and name their addresses in other languages | They ask not to be listed, and then name no other addresses. See "Issues" 12 and "Machines" 8 | An article should be found by its own page. But a full text in HTML is then in no search engine either, and Google Scholar may leave out the address that `citation_fulltext_html_url` names. In 3.6 both can be listed | choice, please review | `Head::noIndex()`, `HeadComposer`, `HtmlText` |
| 453 | The links to feeds in the head have no title | They have the name of the feed | Readers for feeds let one choose between them by the title | choice, please review | `components/layout/head` |
| 454 | The tags for search engines have the name of the journal and the rights in the language of the page, while title and abstract are in that of the article | All in the language of the article | They describe one thing | choice, please review | `ArticleHead` |
| 455 | Pages name version 3.6.0.0 | 4.0.0 | The number of the release is still open, see plan.md | choice, please review | `generator`, `pages/software` |
| 456 | In a list a click on the cover does nothing where the line with the authors is beside it (U13 OPS9) | The whole cover is the link | | fix | `less/ojs/article_summary.less` |

## Issues, categories, search, announcements, texts

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 3 | Pages after the last one are empty for categories and searches, 404 for the archive | 404 everywhere | | choice | all lists |
| 4 | An image of a category has addresses with its id | The image has its own public address. The old ones lead there. The picture is not made smaller | Covers are not either | choice | `CategoryController` |
| 5 | A category names only its parent, and a text of the old theme is missing (E14) | It names all categories above it | | fix | `CategoryList::above()` |
| 6 | A search needs words; author, sections, categories, journal and order are only for those who know the address (E28) | They are in the form, and each is enough for a search | | fix | `SearchForm`, `<x-search-form>` |
| 7 | A date needs year, month and day, else it is ignored. 31 February is 3 March, and the last day of the range is left out | A year is enough. For a day that does not exist the last one of the month is taken. The last day belongs to the range | | fix | `SearchForm` |
| 10 | `search/search` and `search/index` are the search too. `search/similarDocuments` has an address, but nothing behind it | All lead to `search`, with the same question | One address for one page | choice | `routes/web/site/search.php` |
| 11 | Results of the site do not say of which journal they are | The journal is above the title. Journals that publish elsewhere are not offered | | fix | `pages/search` |
| 12 | Nothing keeps pages of search results out of search engines | They ask not to be listed. The empty form can be | | choice | `SearchController` |
| 13 | All announcements are on one page. An announcement shows neither its date nor its image | The list has pages, an announcement shows both | | fix | `AnnouncementController` |
| 16 | `about/editorialTeam` (until 3.4) is not found | It leads to the masthead | Many sites link to it | choice | `MastheadController` |
| 17 | The page about submissions links to a register page that is not there (E13), also if nobody can register | The right link, or only that for signing in | | fix | `AboutController` |
| 18 | An information page without text is an empty page | 404, as for the privacy statement | | choice | `InformationController` |
| 20 | The static pages plugin has pages of its own, beside the custom pages of the menus | Its pages become custom pages at the same address when upgrading, in journals where it was on. If both exist, the custom page stays. The tables of the plugin are kept | Two tools for one thing | choice, please review | migration `adopt_static_pages` |
| 21 | Numbered lists have bullets, tables no lines, indents are on the wrong side from right to left | Fixed for all texts | | fix | `html-text.css` |
| 22 | A table of contents names the authors also in sections that leave them out, and no list has page numbers (E19) | Both as the settings and the metadata say. In the search, categories and on the home page the authors are always named | The setting speaks of the table of contents | fix | `IssueSection::showsAuthorsOf()`, `<x-article-summary>` |
| 23 | Categories are ordered by the bytes of their names, those without a name in the language last | By the alphabet of the language, with numbers as numbers, everywhere | "Émile" stands beside "Emil" | choice | `CategoryList`, `Languages::alphabet()` |
| 24 | MySQL finds the path of a category in any letter case, PostgreSQL does not | Another letter case leads to the address of the category, on both | Links that worked keep working, and there is one address | choice, please review | `Site\CategoryController` |
| 25 | A table of contents shows links to additional files too | Only the full texts, as in all other lists: categories, the search and the latest articles. Additional files are on the page of the article | The link of a data file looks like that of the article | fix | `IssuePresenter` |
| 481 | Eidos counts "1 Results", and shows "Download" with the usual icon at an article that needs a subscription | "Found one item.", and the padlock as everywhere, see 23 of "Themes, layout, menus, home page" | One does not find out only after the click | choice | `pages/search.blade.php`, `GalleyLinks` |
| 508 | A category lists a new article after the waiting jobs have run | At once | It is asked for from the database, not from the index of the search | better | `Articles::inCategory()` |

## Articles

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | Tabs, comments, reviews and the usage chart need Vue and two calls to the API | All of it is in the page. Tabs and the order of reviews are links with addresses, a small script saves loading the page again | It works without a script, and search engines find reviews and comments | choice | `article/tabs`, `tabs.js` |
| 2 | Links to a review say `?tab=`, which the page ignores (E25) | Both `tab` and `section` count, links have `section` | | fix | `ArticlePresenter` |
| 4 | The old version of an article has the title of the current one (R6) | Its own title. Search engines are led to the current version, which alone has the tags for Google Scholar | A reference has to find what was cited, but one article should be listed once | choice, please review | `ArticleHead` |
| 5 | An article answers at its number, its path and the paths of other versions | One address. The others lead to it and keep version, galley and query | | choice | `FindsArticles` |
| 6 | Comments: "load more" by script | Pages with as many as the journal has "Items per page", those on the current version first, then those on earlier ones | | choice | `ReaderComments` |
| 7 | The writer of a comment sees "awaiting approval" also after it was hidden | Two different texts. Who has reported a comment sees that too | | fix | `article/comment` |
| 10 | The last recommendation of each reviewer counts | The same | | choice | `PublicReviewRecord` |
| 11 | A version of record ends the peer review; before it, rounds count by the rules of `OpenPeerReviewVersionRules` | The same rules, in one place | | choice | `PublicReviews` |
| 12 | The usage chart is drawn by a script | Bars made by the server and a table. By month, after two years by year | | choice | `UsageChart` |
| 14 | Section, pages, issue with DOI, funders, article number, roles of contributors are missing (E19) | They are blocks, and in the tab "Metadata" | | fix | `Blocks/Article` |
| 15 | An address in a reference takes the bracket or full stop after it along | It ends where it should. A DOI without `https` is a link too | | fix | `Links` |
| 17 | Only the PDF viewer opens in the page; what no plugin shows is saved | HTML is part of the application, PDF.js a plugin that is switched on, also for whole issues. Anything else is saved | | choice | `FileViewer` |
| 523 | `{$currentUrl}` in a full text in HTML is the address of the file | That of the page around it, in all three applications | It is the address that readers can cite and send on | choice | `HtmlGalley`, `HtmlBook` |
| 18 | XML galleys can be shown by the Lens viewer | They are saved. The place for a viewer is there | See interop.md, R112 | choice, please review | `FileViewer` |
| 19 | Files cannot be read in parts (R14) | They can, and only the first part counts. The page around a text does not count | | fix | `ArticleFileController` |
| 22 | The citation is made for each view of an article | When somebody asks for it. The window shows a page that can be opened on its own | | choice | `citation-styles` |
| 23 | RIS has the date as `%2025/%12/%16` and all pages in one field. BibTeX comes from a citation style, with fields such as `place` and `abstractNote` that reference managers do not know | Both are written by the plugin itself, with the usual fields: `address`, `abstract`. The file has a short name without spaces and capital letters | | fix | `ReferenceFile` |
| 25 | "Original work published 2025" for a new version in the same year | Only for another year | It is no other work | choice | `Citation` |
| 26 | Same author: by name only | By ORCID iD or by name, the most read first. Similar articles: those with most keywords in common, not a search for the words | | choice | `recommend-by-…` |
| 27 | A review whose comments an editor makes public does not show (U13 OJS12) | It shows, also if the journal has no open reviews. The names stay hidden as before |  | fix | `PeerReviewBlock`, `ArticlePresenter` |
| 29 | A full text in another language than the page looks like any other | Its link names the language |  | fix | `GalleyLinks` |
| 30 | An article without a cover shows none | It shows that of its issue, linked to the issue | As the old theme does it | fix | `CoverImageBlock` |
| 31 | The error for a report of a comment closes the window and the text is lost (U14 A14) | The report stays open with the text and the reason. One person can report a comment once |  | fix | `ReportCommentRequest`, `article/comment` |
| 32 | Only the fill of an icon tells a confirmed ORCID iD from another one (U14 A15) | Also "(unauthenticated)" for screen readers and in the list of comments |  | fix | `<x-orcid-link>`, `UserCommentText` |
| 33 | The citation style of ABNT shortens given names to initials and has no address and no day of access (U13 A7, A14) | As NBR 6023:2018 wants it | Brazilian journals have to follow it | fix, please review | `associacao-brasileira-de-normas-tecnicas.csl` |
| 34 | The history of the peer review shows for articles that were never sent to review (U76 A25), and says "completed" without any review (U76 A85) | Only when there was a round. "Completed" takes at least one review that the editors have confirmed |  | fix | `PublicReviews`, `PublicReviewRecord` |
| 35 | A review is headed by the recommendation as the journal words it (U76 A30) | By the general one, like the summary above it | Both say the same | choice | `article/review` |
| 36 | Views from before the publication, e.g. of editors, count (U76 A87) | Only since the first publication |  | fix | `ArticleUsage` |
| 37 | Eidos always shows the numbers of use (U76 A27). In the default theme they are chosen | An option of the theme, on by default. Journals that had the default theme without a chart go on without the numbers |  | choice, please review | `EidosTheme`, migration `keep_usage_statistics_hidden` |
| 490 | The notice that a full text is of an older version has the date as 2026-09-25 | As the journal writes dates | | better | `ArticleGalleyController` |
| 491 | In the reader of an older version, the arrow and the title lead to the current one | To the version that the text belongs to. The notice above the text has the link to the current one | Whoever goes back expects the page they came from | fix, please review | `ArticleGalleyController`, the same for books and preprints |
| 492 | The number of a file of an earlier version is not found if that file has an address of its own | It leads to the article, as its address does | There are links to it | better | `FindsArticles` |
| 493 | The settings of the citation formats have no primary one until somebody chooses it, and use APA | APA is chosen there. "None" cannot be chosen, as for any setting of a plugin that always has a value | It says what readers get | better | `pluginSettingsForm.js` |
| 509 | If the primary citation format is not among the additional ones, no choice leads back to it once another one is shown | It is in the list while another one is shown | Nobody should have to load the page again | better | `WorkCitation::styles()` |

## Subscriptions, payments, accounts, ORCID

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | The page about subscriptions, its links and the menu entries need payments to be switched on, although many journals sell subscriptions by email | They are there if the journal requires subscriptions. Without payments there are no buttons, only prices and the contact | Readers of a locked article have to learn whom to ask | choice, please review | `Site\SubscriptionController`, `Menu`, `FindsArticles` |
| 2 | The page is also there in a journal that is free to read, if it takes payments | 404 | | fix | `Site\SubscriptionController` |
| 4 | Types are a table that does not fit on a phone | A list with name, format, duration, price, description | | choice | `pages/subscriptions` |
| 5 | The form for buying does not know which type the reader was looking at | "Subscribe" stands beside each type and brings it into the form | | choice | `SubscribeRequest`, `subscriptions/subscribe` |
| 10 | Money that PayPal holds back counts as an error | The payment waits, the journal is told, a manager confirms it | | choice | `CaptureController` |
| 11 | A spam check needs a script, and nothing says so | A text says it | | fix | `auth/captcha` |
| 13 | `orcid/verify`, `orcid/authorizeOrcid`: connecting an iD | The addresses stay, because they are registered at ORCID | See O1 to O10 in [interop.md](interop.md) | choice | `OrcidController` |
| 482 | Countries are listed by the bytes of their names, so "Åland Islands" is the last | By the alphabet of the language. Some names are written as Unicode does, e.g. "Côte d’Ivoire" with a curly apostrophe | "Å" is looked for near "A" | choice | `CountryNames` |

## Machines: OAI-PMH, feeds, sitemap, archives, old addresses

OAI-PMH itself has its rows in [business.md](business.md).

| # | Before | Now | Why | Status | Where |
|---|---|---|---|---|---|
| 1 | JATS in OAI-PMH needs a second plugin for the front, otherwise no article has a record | The front is made from the metadata by the plugin itself. It is valid by the DTD if the journal has an ISSN | | choice | `plugins/oai-jats` |
| 4 | Feeds of articles: `displayItems` is `1` in new journals, which counts as the latest articles | A migration makes it `recent`. 30 articles, at most 500 | | fix | `packages/plugins/web-feed` |
| 5 | Announcements in a feed have no order, their dates are wrong in Atom | The newest first, valid dates | | fix | `plugins/announcement-feed` |
| 6 | An unknown format of a feed is an error 500 | 404 | | fix | `FeedFormat` |
| 7 | Each plugin has three templates that write XML | One writer for each format, for all plugins | | choice | `Pkp\Core\Feeds` |
| 10 | `robots.txt` is a file that knows no sitemap | Made by the application. A file in `public/` still wins | | choice | `SitemapController` |
| 11 | LOCKSS and CLOCKSS have the same page twice, in the direction of the language of the reader | One page. In English as before, now also read from left to right | | choice | `ManifestController` |
| 12 | Articles without an issue are in no manifest | The same | The networks for preservation collect by year and issue. Another manifest needs their agreement | choice, please review | |
| 13 | Addresses of versions 2 and 3 | One table, 301, the query stays. The JATS XML that had an address of the API leads to its new one | | choice | `routes/web/site/moved.php` |
| 17 | RSS 2.0 names the authors who show in lists, with their roles; the feed of the new application named all without roles | As before: "Ana Silva (Author); Bo Li (Translator)". Atom and RSS 1.0 have one element for each contributor |  | fix | `ArticleFeed` |
| 18 | The tags for search engines have "&amp;amp;" and "&amp;lt;" (U20 A7); text after a "<" is lost | Plain text. Only a letter after "<" begins an element, so "P<0.01" stays, also in emails, exports and titles of pages |  | fix | `Html::text()`, `ArticleHead` |
| 19 | The plugins "Dublin Core" and "Google Scholar" can be switched off (U20 Rule 15) | The tags are always there | Nobody who publishes an article wants it not to be found | choice, please review | `ArticleHead` |
| 20 | The date for search engines is that of the version, the page shows that of the first one (U20 A8) | Page, citation and tags all have the date of the version that is shown | They describe one thing | choice, please review | `ArticleHead` |
| 21 | Search engines get the names of authors without the "Preferred Public Name" (U20 A9) | The name that the page shows |  | choice | `ArticleHead` |
| 22 | A journal that is not public yet asks search engines to leave out each page | The same |  | choice | `HeadComposer` |
| 23 | LOCKSS and CLOCKSS pages: "Copyright" only with a "Copyright Notice", and "Rights" with a promise of open access that nobody can change (U67 A1, A2) | "Copyright" shows the license terms if there are any, "Rights" is gone |  | fix | `pages/manifest.blade.php` |
| 24 | LOCKSS and CLOCKSS cannot collect a journal that needs signing in or is not enabled, and nobody says so (U67 A4) | The same, but the tab "Archiving" says it | Such a journal has chosen to show nothing to guests | fix | `ContextSettingsResource`, `addArchivingFields()` |
| 26 | Feeds are in the order in which submissions were changed last | The same. Publishing a version counts, editing one or making a new one does not | A correction is no news | choice | `MarkPublicationChanged` |
