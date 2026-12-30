# Public site

What readers see: Blade pages, rendered on the server, in Eidos or the default theme. All pages work without JavaScript; scripts
make them more comfortable. The addresses are those of 3.6:
they are in emails, in search engines and at Crossref, and must not change.

## From address to page

    routes/web/*.php  →  controller  →  query, access service  →  view('pages.article', …)

- One controller per kind of page in `app/Http/Controllers/Site`. It answers with a view and names every variable the
  view gets. A view does not query, and nothing is shared behind its back except what `SiteComposer` gives to the layout
  (journal, menus, user).
- Views get models with all relations loaded (lazy loading is an error outside of production) and use their methods:
  `$publication->title`, `$galley->url()`.
- Who may read what is asked in one place, `App\Payments\Access`: a decision with a reason, for one galley or for a
  whole table of contents at once. Pages, padlocks, API, OAI and search use the same answer.
- `GET` never changes anything, apart from the usage log. Buying is a `POST`.
- `{{ }}` escapes. HTML from users goes through `<x-html :value="…" />`, which cleans it. Titles with markup:
  `<x-title>`; for `<title>` and meta tags the plain text of it.
- A text can be in another language than the page, if nobody translated it. `<x-html>`, `<x-title>` and, for plain text,
  `<x-text>` mark it with its language and direction when they get the value in all languages, `$category->title` and
  not `$category->title->best()`. Without this the full stop of an English sentence is on the wrong side of an Arabic
  page.

## How a page is made

1. **Route**, in a file for the kind of page in `routes/web/site/`, e.g. `issues.php`. All files there are loaded,
   before the address that catches the rest, and are for guests: the group around them has `readers` (closed journals)
   and an `ETag`. Add `content` for issues and articles, which a journal can publish elsewhere.

       Route::get('{journal}/issue/view/{address}', [IssueController::class, 'show'])
           ->middleware('content')->name('issue.show');

2. **Controller** in `app/Http/Controllers/Site`. It finds the thing, refuses with 404 what the reader may not know of,
   reports the usage and names all variables:

       public function show(Request $request, Journal $journal, string $address): View
       {
           $issue = $journal->issues()->with('doi', 'galleys')->whereUrlId($address)->firstOrFail();
           abort_unless($issue->published || $request->user()?->can('view', $issue), 404);

           event(ContentViewed::issue($journal, $issue));

           return view('pages.issue', [
               'head' => Head::page($issue->identification())
                   ->description($issue->description)
                   ->canonical(fn () => $issue->url())
                   ->image($issue->cover()['url'] ?? null),
               'contents' => $this->presenter->data($issue, preview: ! $issue->published),
           ]);
       }

3. **View** in `packages/eidos/resources/views/pages`. The controller calls it `pages.issue`, and a theme can have its
   own:

       <x-layout :$head class="page-container page-issue">
           <x-issue-toc :data="$contents" :heading-start="1" />
       </x-layout>

4. **Style** in `packages/eidos/resources/css/components/issue-toc.css`, imported in `main.css`; a script, if there is one,
   in `packages/eidos/resources/js`, imported in `main.js`. `npm run dev:ojs:site` builds them into `public/build-site` after every change.

5. **Test** in `tests/Feature/Site`: what is shown, who gets 404, the addresses of before, and that ten articles need as
   many queries as two. Scripts and styles need not be built for tests.

Texts are messages, `{{ __('issue.published') }}`. Those that only Eidos has are in `packages/eidos/lang/en/eidos.po`,
those that core classes use too in `lang/en/*.po`.

### Layouts

| | |
|---|---|
| `<x-layout :$head>` | header, content, footer. The class is that of `<main>` |
| `<x-layout.basic :$head :title>` | the same for a page of text |
| `<x-layout.galley :$head :title :back-url :download-url :notice>` | a full text that fills the window |
| `<x-layout.system :title>` | signing in, forms and questions, without menus. Its parts are `<x-system.input>`, `select`, `checkbox`, `fieldset`, `message` |

The layouts and all in `components/header`, `menu` and `footer` have `$frame` (an `Pkp\Core\Website\Frame`: journal or site,
reader, menus, languages). All views have `$theme`. If something else needs the frame, pass it on.

After a form: `redirect()->…->with('status', __('…'))`, or `with('error', …)` for what went wrong; the layouts show it.
The errors of a validation are at their fields.

### Components

| | |
|---|---|
| `<x-article-summary :article heading="h3" :galleys :cover :above>` | an article in a list. The query has `Articles::SUMMARY` |
| `<x-issue-toc :data>` | an issue with its contents, from `IssuePresenter::data()` |
| `<x-issue-summary :issue :cover>`, `<x-issue-identification>` | an issue in a list |
| `<x-announcement-summary :announcement>` | |
| `<x-download :galleys :of>`, `<x-galley-link :galley>` | full texts with padlock and price, from `GalleyLinks::ofArticles()` for a whole list |
| `<x-pagination :paginator>` | with `:url="fn (int $page) => …"` if the address has the page in its path |
| `<x-date :value>`, `<x-orcid-link>`, `<x-arrow-link>`, `<x-notice>`, `<x-icons.…>` | |
| `<x-locked :subscriptions-url>` | what helps a reader who has no access. What can be bought goes into `actions`, as `<x-buy-button :action :price>` |
| `<x-subscription-status :subscription>`, `<x-subscription-contact :journal>` | |
| `<x-system.input>`, `<x-system.textarea>`, `<x-system.select>`, `<x-system.checkbox>` | fields in `<x-layout.system>` with label, help, error and what was entered. A name can be `institution[name]` |
| `<x-dropdown>`, `<x-dialog>`, `<x-reveal>`, `<x-carousel>` | how to use them is written in each file |
| `data-tabs`, `data-copy` | parts of a page with addresses, a button that copies: `packages/eidos/resources/js/tabs.js`, `copy.js` |
| `<x-html :value>`, `<x-title :value>`, `<x-text :value>` | texts from people, see above. `inline` for one line, `trusted` for what only those write who may change the website. Announcements are cleaned, because others may write them |
| `<x-shown-block :$block>` | a block that was chosen, or nothing if it fails |
| `<x-slot-for name="…">`, `<x-island name="…">` | for plugins, for Vue |

## Themes

A theme is a plugin whose provider extends `Pkp\Core\Website\Theme`:

    final class EidosTheme extends Theme
    {
        public function options(Journal|Site $owner): array          // Fields, as for settings
        public function defaults(): array                            // others for the options of its parent
        public function menuAreas(): array                           // where menus can be placed
        public function cssVariables(ActiveTheme $theme): array      // what follows from the options
        public function boot(): void                                 // extend(), listen(), fill() as in every plugin
    }

- `options()` gets the journal or the site, because the site has fewer options and other blocks. Views read them with
  `$theme->option('header')` and `$theme->text('…')` for those in several languages. The API is that of the settings of
  every plugin, `…/plugins/{theme}/settings`. An empty list that was saved is an empty list, not "not set".
- There are two that have every page: Eidos in `packages/eidos`, for journals, and the default theme of 3.6 in `packages/default-theme`,
  for all three applications. `ThemeContractTest` goes through the views and components that controllers, blocks and plugins ask
  for, and fails if a theme without a parent lacks one. Core only
  has views that say nothing about the look: signing in, unsubscribing, `<x-html>` and the like.
- `contents()` says what the pages show, `PageContents`: the blocks of the home page, which metadata an article has beside its text, and
  so on. Presenters ask for nothing that is not in there, and know no option of a theme.
- Another theme names its parent in `plugin.json` (`"parent": "eidos"` or `"default"`) and replaces single views by putting a file of
  the same name in its `resources/views`. It can replace views of plugins in `resources/views/vendor/{plugin}`, as usual
  in Laravel. It has the options, menu areas and variables of its parent, and adds or replaces some. What was chosen for the
  parent goes for it, too, until something else is chosen there.
- Other colours are other `defaults()`, so that a journal can still change them: `['primary_color' => '#1F4D2B', 'accent_color' => …]`.
  The names are in `EidosTheme::colors()`, the variables of the style sheet that follow from them in `Eidos\Palette`.
- To add to a view instead of replacing it, the file includes that of the parent by the name of its plugin:
  `@include('eidos::components.footer.index')`.
- Its scripts and styles are `siteScripts` and `siteStyles` in `plugin.json`, and are loaded after those of its parent.
- A theme is chosen, not switched on. What it does in `boot()` goes for the journals that use it or a theme made from
  it.
- If the stored theme is not installed, the usual one is used and the setting is left alone. Which one that is, for new journals
  too, says `theme` in `config/pkp.php`: Eidos in OJS, the default theme in OMP and OPS. It has to be there.
- How a theme of version 3 is ported says [plugins.md](plugins.md#porting-a-theme-of-version-3).
- A theme whose options throw leaves the website to the usual one, and variables that throw are left out. The log has the error.

`tests/fixtures/themes` has examples that `ThemeTest` uses: Seaside is made from Eidos, with an option, another default,
a menu area, scripts, styles and views in place of others; Storm is made from Seaside, with a text in several languages,
a block and a view that adds to that of its parent.

`Pkp\Core\Website\Themes` finds the theme and its parents; the middleware `UseTheme` puts their directories in front of the
others when the journal of the request is known. Error pages use it too. If the database is not there, the error page is
the usual theme without a journal.

## Blocks

`HomepageBlock`, `WorkBlock` and `SidebarBlock` in `packages/core/src/Extensions/Contracts`: a key, a title, `data()` and a view.
Core has those of 3.6, themes and plugins add more with `extend()`. The journal chooses and orders them; only the chosen
ones are loaded. The keys stored by 3.6 (`homepage-blocks.search`, `metadata-blocks.doi`, `browseblockplugin`) stay
valid. A key that nobody knows is skipped and kept.

    final readonly class CategoriesBlock implements HomepageBlock
    {
        public function __construct(private CategoryList $categories) {}

        public function key(): string { return 'homepage-blocks.categories'; }
        public function title(): string { return __('…'); }
        public function view(): string { return 'components.homepage-blocks.categories'; }
        public function isFor(Journal|Site $owner): bool { return $owner instanceof Journal; }

        public function data(Journal|Site $owner): ?array   // null: nothing to show
        {
            $categories = $this->categories->main($owner);

            return $categories->isEmpty() ? null : ['categories' => $categories];
        }
    }

A `WorkBlock` gets the `WorkPage`, which has loaded all that belongs to the article. The blocks of core are made
known in `WebsiteServiceProvider`. Blocks that managers write (`CustomBlocks`) are sidebar blocks.

A plugin that wants to add something at a place that is not a list uses a slot:
`<x-slot-for name="work.main" :work="$article" />`, filled with `$this->fill('work.main', view: 'crossref::cited-by')`.
The list of slots is in [plugins.md](plugins.md); a view that has a new one adds it there.

## Scripts

- Menus, dialogs, accordions and tabs are HTML (`<details>`, `<dialog>`, `popover`, links with `?section=`) with small
  scripts for keyboard and comfort.
- The page of an article needs no Vue. Its tabs are all in the page and have addresses (`?section=`), comments are
  forms, the usage chart is HTML with a table, and the window with the citation shows a page that also stands alone. So
  everything works without a script and is found by search engines, and Vue is not loaded.
- What does need Vue is an island: `<x-island name="usage-chart" :props="…" />` renders an element with the props as
  JSON in an attribute; `packages/core/resources/js/site/islands.js` mounts the component on it when it comes into view. What is in
  the element shows until then, and stays without JavaScript. There are no Vue templates in the HTML of the server, and
  pages need no `unsafe-eval`.
- `pkp.islands.add(name, (element, props) => …)` makes one known, from core or a plugin. For a Vue component:
  `add('comments', islands.vue(() => import('./Comments.vue')))`. Vue is only loaded on pages that have such an island.
- Files of a plugin named in `siteScripts` and `siteStyles` are served from `/build/plugins/{name}/…?v=`, by the
  application itself, so nothing has to be copied into `public`.

## The page of an article

`Articles::find()` and `page()` load it, `ArticlePresenter` adds what surrounds it (blocks, tabs, reviews, comments,
usage), `ArticleHead` the tags for Google Scholar and Dublin Core (`WorkHead` of the core, and what only articles have). `FindsArticles` is for all controllers with an
article in the address: 404 for what a reader may not know of, one address for each article, and what helps without
access.

A full text opens in the page if a `FileViewer` can show its type, otherwise it is saved. `HtmlText` of the
core prepares HTML, and `HtmlGalley` tells it what is only in a journal. The browser runs it in a sandbox as if it came
from another site, so it cannot act for the reader who is signed in.
Because the browser sends no session from there, pictures and styles of a text that is not free, or of a journal
whose readers have to sign in, carry a key (`EmbeddedFileKey`). A visit counts when the file is sent, not when the page around it opens.

## Head, search engines, machines

`Head` collects title, canonical, `hreflang`, Google Scholar, Dublin Core, Open Graph and feeds of a page; plugins add
to it with the event `HeadComposing`. The canonical address is given as a function, because it is asked once for every
language of the journal. The tags for articles and issues are added by whoever makes those pages. OAI-PMH, feeds,
sitemap, LOCKSS and the redirects of addresses of older versions have controllers of their own.

| | |
|---|---|
| OAI-PMH | `Pkp\Core\Oai`, which asks `OaiSource` of the application for its records: `App\Oai\ArticlesForHarvesters`. Formats are classes with the contract `OaiFormat`, from plugins too, such as `plugins/oai-jats`. The set `driver` is in `DriverSet` |
| Feeds | A plugin fills a `Feed` with `FeedEntry` and returns `$feed->toResponse($format)`: Atom, RSS 2.0 and RSS 1.0. See `packages/plugins/web-feed` |
| Sitemap, `robots.txt` | `ContextSitemap` of the core. A new list of works for guests has to be added to `IssuesInSitemap` |
| LOCKSS, CLOCKSS | `ManifestController`, English. The sentence of permission in `PreservationNetwork` is read by programs: never change it |
| Search | `SearchPage` of the core has the form and the results, `SearchEngine` finds them. An application says in its `SearchController` what a result shows, and in `WorkFiles` which files are read |
| Old addresses | `routes/web/site/moved.php`, here and in the core for those of all applications. `index.php` and the parameters of version 2 are the business of `RewriteUrl`, the language that of `SetLocale`. An address that moves gets a line there and one in `OldAddressTest` |

Tests validate all of it against the schemas in `tests/fixtures/schemas`. Some of them are written from the standard by
hand, because the official file was not at hand; a comment in the file says so.

## Speed

- A page of a published article does a fixed number of queries, whatever the number of galleys, authors and references;
  tests count them. The frame around it takes about ten.
- No file cache for whole pages as in 3.6. Pages for anonymous readers have an `ETag`. What is
  expensive is either cached (the usage of an article, for some hours) or not in the page at all: the citation is made when
  somebody asks for it.
