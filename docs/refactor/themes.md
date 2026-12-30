# Themes

How the public pages look. A theme is a plugin, so [plugins.md](plugins.md) holds for it too: `plugin.json`, options as fields, installing.
What the pages are made of is in [public-site.md](public-site.md).

Two themes have every page: the **default theme** of 3.6 in `packages/default-theme`, for all three applications, and **Eidos** in
`packages/eidos`, for journals. Every other theme is made from one of them and has only what is different.
In a release they are in `vendor/pkp/default-theme` and `vendor/pkp/eidos`.

- [Make a theme](#make-a-theme) in five steps
- [The contract](#the-contract): what a theme answers, gets, and has to have
- [Porting a theme of version 3](#porting-a-theme-of-version-3)

## Make a theme

Without a build, in the directory of an application. The example runs in all three; here it is in `apps/omp`.

1. `plugins/harbour/plugin.json`:

   ```json
   {
       "name": "harbour",
       "apps": ["ojs", "omp", "ops"],
       "title": "Harbour",
       "version": "1.0.0",
       "namespace": "Harbour\\",
       "provider": "HarbourTheme",
       "parent": "default",
       "siteStyles": ["dist/site.css"]
   }
   ```

2. `plugins/harbour/src/HarbourTheme.php`. All of its methods can be left out:

   ```php
   <?php

   namespace Harbour;

   use Pkp\Core\Fields\Field;
   use Pkp\Core\Models\Context;
   use Pkp\Core\Models\Site;
   use Pkp\Core\Website\Theme;

   /** A theme made from the default one, for all three applications. */
   final class HarbourTheme extends Theme
   {
       /** Beside those of the default theme. One of the same name takes the place of that. */
       public function options(Context|Site $owner): array
       {
           return [
               Field::string('opening_hours')->localized()->label('Opening hours')->description('At the end of every page.'),
               // Not to be chosen: the header has no picture.
               Field::boolean('use_homepage_image_as_header')->hidden()->readOnly()->default(false),
           ];
       }

       /** Other values for options of the default theme. This one is the variable --base-colour of its styles. */
       public function defaults(): array
       {
           return ['base_colour' => '#0B3C49'];
       }

       /** Beside the two of the default theme, which are in the header. */
       public function menuAreas(): array
       {
           return ['footer' => 'Footer'];
       }
   }
   ```

3. `plugins/harbour/dist/site.css`, which is loaded after the styles of the default theme:

   ```css
   .harbour {
       border-top: 4px solid var(--base-colour);
   }
   ```

4. One view in place of that of the default theme, `plugins/harbour/resources/views/components/footer/index.blade.php`. The file has the
   same path as [the one that it replaces](../../packages/default-theme/resources/views/components/footer/index.blade.php):

   ```blade
   <div class="pkp_structure_footer_wrapper harbour" role="contentinfo">
       <a id="pkp_content_footer"></a>
       <div class="pkp_structure_footer">
           <x-menu :items="$frame->menu('footer')" class="harbour_menu" />
           <p class="harbour_hours">{{ $theme->text('opening_hours') }}</p>
       </div>
   </div>
   ```

5. `php artisan plugin:list harbour` says whether something is wrong. Then choose it under Settings, Website, Appearance, Theme, as a
   manager of the press.

While you work on it, load pages without the cache of the browser: styles and scripts are kept for a year under their `version`.
How others get it is in [Handing it out](plugins.md#handing-it-out). The same theme with its tests is in
`packages/default-theme/tests/fixtures/themes/harbour`.

A theme made from Eidos works in the same way, only for `ojs`. Its colours are options: other `defaults()` such as
`['primary_color' => '#1F4D2B', 'accent_color' => '#F2A541']` leave the choice to the journal. The names are in `EidosTheme::colors()`.
`apps/ojs/tests/fixtures/themes` has two: Seaside is made from Eidos, Storm from Seaside.

## The contract

What the application and a theme promise each other. These names stay.

### What a theme answers

| In `plugin.json` | |
|---|---|
| `parent` | the theme that it is made from. Without one it has to have [every view](#views-that-a-root-has-to-have) itself |
| `siteStyles`, `siteScripts` | files in `dist`, loaded after those of the parent. Scripts are modules, so they run when the page is there |
| `settingsName` | for a theme of version 3, see [below](#porting-a-theme-of-version-3) |

| Method of the provider | |
|---|---|
| `options(Context\|Site $owner)` | what can be chosen, as [fields](plugins.md#settings). The site can have fewer than its journals. Those of the parent stay |
| `defaults()` | other values for options of the parent. What was chosen for the parent goes before them |
| `menuAreas()` | places for menus beside those of the parent. A view shows one with `$frame->menu('footer')` |
| `cssVariables(ActiveTheme $theme)` | variables of CSS that follow from the options, added to those of the parent. `['--accent' => $theme->option('accent_colour')]` |
| `contents(ActiveTheme $theme)` | what the pages show, a [`PageContents`](#what-the-pages-show). Nothing: as the parent |
| `views()` | its directories with views, `resources/views` if it says nothing |
| `boot()` | `listen()`, `fill()`, `extend()` as in every plugin. It goes for whoever uses the theme or one made from it |

A theme is chosen, not switched on. If its options throw, the website has the usual theme; variables and contents that throw are left out.
The reason is in `storage/logs`. Which theme is the usual one says `theme` in `config/pkp.php`: Eidos in OJS, the default theme in OMP and OPS.

### What the pages show

Controllers know no theme and no option. Before they look something up, they ask for this, `Pkp\Core\Website\PageContents`:

| Property | |
|---|---|
| `homeBlocks` | names of the blocks of the home page, in their order. The default theme has none: its view of the home page says itself what it shows |
| `highlightedMetadata`, `sidebarMetadata` | names of the blocks above the text of a work and beside it |
| `shareLinks` | `email`, `x`, `copy` and so on, for articles |
| `showsUsage` | whether the use of a work is counted for its page |
| `fullTextsInLists`, `coversInLists` | links to the files, and covers, in a table of contents |
| `latestIsContinuous` | the latest works of the home page are only those that came out by themselves |
| `commentsByVersion` | the page has the comments of all versions, not only of one |
| `searchListsAll` | the search page lists everything until somebody searches |

### What a view gets

- `$theme` in all views: `$theme->option('base_colour')`, and `$theme->text('opening_hours')` for one in several languages.
- `$frame` in the layouts and in all of `components/header`, `menu`, `footer`: name, logo, addresses, menus, languages, reader, sidebar
  (`Pkp\Core\Website\Frame`). Hand it on to others like any prop.
- What its controller names. Nothing is looked up in a view: all relations that it needs are loaded, and one that is not throws an error
  outside of production. The same view of the default theme shows how each of them is used.

**In all three**

| View | Beside `head` |
|---|---|
| `pages.home` | `name`, `blocks` |
| `pages.about`, `pages.contact` | `context` · `address`, `people` |
| `pages.submissions` | `context`, `isOpen`, `sections`, `submitUrl`, `privacyStatement`, `invitation` |
| `pages.masthead`, `pages.masthead-history` | `roles`, `reviewers`, `reviewersOf`, `text`, `historyUrl` · `roles`, `text` |
| `pages.announcements`, `pages.announcement` | `introduction`, `announcements`, `images`, `url` · `announcement`, `image`, `listUrl` |
| `pages.text` | `title`, `text`, and `editLink` for information: privacy, custom pages, information, about this system |
| `pages.orcid` | `howAndWhy`, `display` |
| `pages.search` | `form`, `results`, `choices`, `isSite`, `url`; also `galleys` and `browseUrl` in OJS, `covers` in OMP |
| `errors.page`, `errors.trouble` | an error in the frame of the website · without anything, as the database may not be there |

**OJS**

| View | Beside `head` |
|---|---|
| `pages.article` | what `ArticlePresenter::data()` returns: `article`, `publication`, `context`, `issue`, `cover`, `title`, `galleys`, `tabs`, `comments`, `usage` …, and `isPreview`, `workflowUrl` |
| `pages.issue` · `pages.no-issue` | `contents`, `isPreview` · `archiveUrl` |
| `pages.issues` | `issues`, `covers`, `journalName`, `url` |
| `pages.category` | `category`, `parents`, `subcategories`, `image`, `thumbnail`, `articles`, `galleys`, `url`, `archiveUrl` |
| `pages.article-locked`, `pages.issue-locked` | what somebody without access gets, with prices |
| `pages.subscriptions` · `pages.my-subscriptions` · `subscriptions.subscribe` | `types`, `canBuy`, `articlePrice`, `issuePrice` · `subscriptions`, `offered`, `canPay` · `kind`, `types`, `chosenType` … |
| `pages.manifests`, `pages.manifest` | for LOCKSS. Without a look |

**OMP**

| View | Beside `head` |
|---|---|
| `pages.book` | `context`, `book`, `publication`, `series`, `cover`, `files`, `filesOfChapters`, `formats`, `details`, `sidebar`, `downloads`, `editors`, `isUpdate`, `workflowUrl` |
| `pages.chapter` | `context`, `page`, `chapter`, `book`, `publication`, `series`, `cover`, `files`, `workflowUrl` |
| `pages.catalog` | `title`, `description`, `books`, `covers`, `featured`, `series`, `url` |
| `pages.catalog-series`, `pages.catalog-category` | the same with `series`, or with `category`, `parents`, `subcategories`; also `cover`, `newReleases`, `newReleaseCovers` |
| `pages.catalog-new-releases` | `title`, `books`, `covers` |
| `pages.file-for-sale` | a file that has to be bought first |

**OPS**

| View | Beside `head` |
|---|---|
| `pages.preprint` | `context`, `preprint`, `publication`, `cover`, `galleys`, `supplementaryGalleys`, `downloads`, `sidebar`, `isPreview`, `workflowUrl` |
| `pages.preprints` | `context`, `title`, `description`, `preprints`, `covers`, `url` |
| `pages.section`, `pages.category` | the same with `section`, or with `category`, `parents`, `subcategories`, `thumbnail` |

### Views that a root has to have

A theme without `parent` has all of the above for its applications, and

- the layouts and parts that plugins and other pages are built with: `<x-layout>`, `<x-layout.basic>`, `.bare`, `.galley`, `.system`;
  `<x-system.form>`, `.fieldset`, `.input`, `.select`, `.textarea`, `.checkbox`, `.buttons`, `.button`, `.message`; `<x-date>`, `<x-dialog>`,
  `<x-reveal>`, `<x-icons.cite>`, `<x-icons.copy>`, `<x-metadata-blocks.default>`;
- a view for each block of the sidebar and of a work, `components.sidebar.…` and `components.metadata-blocks.…`, and for those of the home
  page that it offers;
- `components.html-text-style`, the styles of full texts in HTML that bring none;
- the [slots](plugins.md#slots) at their places, or plugins show nothing;
- the `head` through `<x-layout.head :$head>`, which has the tags for search engines, colours, plugins and the style sheet of the journal.

The core has plain views for signing in, registering, payments, invitations and ORCID (`packages/core/resources/views`). They use the
parts above, so they fit every theme, and a theme can replace them.

`packages/core/tests/ThemeContractTest.php` finds what a root lacks. It looks at all themes without a parent, so try yours with it: put it into
`packages/{name}`, or make it `"parent": "default"` and forget about this section.

### Where a view is looked for

The first file that is there is used:

1. `resources/views` of the theme, then of its parent, and so on. The default theme has two directories, first `views-ojs`, `views-omp` or
   `views-ops`, then `views`.
2. `resources/views` of the application, then of the core.

The views of a plugin are first looked for in `resources/views/vendor/{plugin}` of the themes, then in the plugin. To add to a view
instead of replacing it, include that of the parent by the name of its plugin: `@include('default::components.footer.index')`.

## Porting a theme of version 3

Such a theme is made from the default theme (`packages/default-theme`), which
has the pages, classes and options that it had in 3.6, for all three applications. The theme of
[Make a theme](#make-a-theme) is an example, and a test runs it in OJS, OMP and OPS. The directory:

    plugins/harbour/
        plugin.json
        src/HarbourTheme.php
        lang/en/*.po                 was locale/en/*.po
        resources/views              was templates
        resources/less               was styles, if there are any to compile
        dist/                        what browsers get: styles, scripts, fonts and pictures. Nothing else is sent to them

A theme that had no parent, such as those that brought all templates, gets `default` as its parent too, and keeps only the views
in which it differs. Such a theme also

- repeats in `options()` those that it had under a name of the default theme, such as `journalContentOrganization` in Classic. Else what
  was chosen for the default theme goes for it, which was not so before;
- [takes away](#options-of-a-theme) the options of the default theme that its views do not ask for;
- does without the [styles](#styles-of-a-theme) of the default theme.

1. **`plugin.json`**, in a directory `plugins/{name}`. `name` is the old directory with hyphens in place of capitals:
   `defaultManuscript` is `default-manuscript`. If the theme is there before the first upgrade, the journals that had it keep it.
   Later they have the default theme and choose it again under Settings, Website, Appearance. `settingsName` is the old class in
   lower case, `DefaultManuscriptChildThemePlugin` is `defaultmanuscriptchildthemeplugin`, so its options are kept in both cases.
2. **Options**: `init()` becomes `options()`, `defaults()`, `menuAreas()` and `parent`, see [below](#options-of-a-theme).
3. **Styles**, see [below](#styles-of-a-theme).
4. **Templates** become views, see [below](#templates-and-views). Begin with the view of the default theme, not with the old
   template, and only with those in which the theme really differs: many old copies only lack what came later.
5. **Scripts**: files of `dist` in `siteScripts`. They are loaded as modules after the page and after those of the default
   theme, so a script within the page cannot use them yet. jQuery is not there: bring it along if you need it. The script of
   the default theme makes buttons of the entries with a submenu in `#navigationPrimary` and `#navigationUser`. A menu that
   another script opens, e.g. that of Bootstrap, needs other ids.
6. **Hooks** become slots and events, see [plugins.md](plugins.md#moving-an-old-plugin). What a theme gave its templates in `TemplateManager::display` a view works
   out itself in `@php`. If two views need it, that is a component of the theme, e.g. `components/issue-name.blade.php` for
   `<x-issue-name :$issue />`.
7. **Compare** the pages with those of 3.6, also on a phone and signed in: a menu then has an entry to sign out, and that is a form.

If a block of the home page or of the sidebar is missing on a page, its view has failed: the page goes on without it, and the
error is in `storage/logs`.

Raise the `version` with every change: browsers keep styles and scripts for a year under it.

### Options of a theme

| Before | Now |
|---|---|
| `addOption('accentColour', 'FieldColor', ['label' => __('…'), 'default' => '#F7BC4A'])` | `Field::string('accent_colour')->color()->label('…')->default('#F7BC4A')`, with the key of the message. The name in snake case finds what is stored |
| `FieldOptions` with `'type' => 'radio'` · with one box | `Field::string('…')->options(['value' => 'key of the message'])`, but `Field::boolean('…')` if the values are 0 and 1 · `Field::boolean('…')` |
| `FieldText` · with `'isMultilingual' => true` | `Field::string('…')` · `->localized()`, and a view shows it with `$theme->text('…')` |
| `removeOption('typography')` | An option of the same name that is not in the form: `Field::string('typography')->hidden()->readOnly()->default('notoSans')`. What was stored for the default theme is not used then, while in 3.6 a font chosen there still showed |
| another default for an option of the parent | `defaults()` |
| `getOption('baseColour')` · in a template | `$theme->option('base_colour')` in both |
| `addMenuArea('footer')` | `menuAreas()`; those of the parent stay |
| `isColourDark($this->getOption('baseColour'))` | The default theme asks it for its own colour: `--base-colour-text` is white on a dark one, else dark. For other colours take `brightness()` of `DefaultTheme` along, dark is up to 130, and give the result as one more variable in `cssVariables()` |

What a journal has chosen for the default theme goes for the theme made from it as well, until something else is chosen there.
So it was in version 3, and nothing is lost. An option that the theme has in its own `options()` begins anew.
A theme that puts other parts on the home page or on the page of an article does so in the views of these pages. The default
theme does not ask `PageContents` for `homeBlocks` and `highlightedMetadata`, so naming them in `contents()` has no effect there.

### Styles of a theme

The styles of `siteStyles` come after those of the default theme and of the plugins. There are three ways:

- **Adding.** Enough for rules of the theme itself (`addStyle()`), and for the colour and the fonts: these are variables of CSS,
  `--base-colour`, `--base-colour-text`, `--base-colour-border`, `--font` and `--font-heading`. A theme gives them other values,
  and has more of its own, in `cssVariables()`:

  ```php
  public function cssVariables(ActiveTheme $theme): array
  {
      return ['--font-heading' => 'Montserrat, sans-serif', '--accent-colour' => $theme->option('accent_colour')];
  }
  ```

- **Compiling the default theme anew**, for a theme that changes other variables of its LESS, such as `@primary` for the links
  (`modifyStyle('stylesheet', ['addLess' => …])`). `resources/less/site.less` begins with all of the default theme, and what
  comes later wins, also in the rules before. The path leads to the packages at the root of the repository:

  ```less
  @import "../../../../../../packages/default-theme/resources/less/ojs.less";
  @import "variables.less";
  ```

  Then the page needs that of the default theme no more. `resources/views/components/layout/assets.blade.php` of the theme:

  ```blade
  @props(['frame'])
  @vite('packages/default-theme/resources/js/main.js', 'build-site')
  ```

  The view of the default theme also has the picture for the header; keep it if the theme offers that option. Compile again
  with each new version of the application.

  A theme for several applications compiles a file for each from `ojs.less`, `omp.less` and `ops.less`, and names it there in place
  of `siteStyles`:

  ```blade
  <link rel="stylesheet" href="{{ route('pluginFile', ['name' => 'harbour', 'path' => config('pkp.app').'.css', 'v' => $theme->manifest->version]) }}">
  ```

- **Without those of the default theme**, for a theme that had no parent. It has the `assets.blade.php` above, and its own style
  sheets are in `siteStyles`, also those that it brought ready made, such as Bootstrap. Views that it does not replace have the classes
  of the default theme and no rules for them: look at each page once, also at signing in, the search and the messages.

Styles with `['contexts' => 'htmlGalley']`, for full texts in HTML, are the view `components/html-text-style.blade.php`. It is put into texts
that bring no styles of their own, and gets the variables of the theme as `$variables`.

LESS is no longer compiled on the server, but once in a clone of the repository after `npm ci`. With this `vite.config.mjs` in the
theme, `npx vite build apps/ojs/plugins/harbour` makes `dist/site.css` and puts the fonts and pictures that it names beside it:

```js
export default {
	base: './',
	publicDir: false,
	// Not the one of the application.
	css: {postcss: {}},
	build: {
		emptyOutDir: false,
		assetsInlineLimit: 0,
		rollupOptions: {
			input: import.meta.dirname + '/resources/less/site.less',
			output: {assetFileNames: '[name][extname]'},
		},
	},
};
```

For a file for each application, `input` is a list: `['ojs', 'omp', 'ops'].map((app) => import.meta.dirname + '/resources/less/' + app + '.less')`.

What has to change in the LESS:

- A division needs brackets, `(100% / 4)`. Without them it is sent to browsers as it stands, which then leave out the rule. The build does
  not say so: look for every `/` in the LESS.
- An option is a variable of CSS there: `@accent: var(--accent-colour);` in place of `addLessVariables`. LESS cannot compute with
  it, so `darken(@accent, 10%)` becomes `hsl(from @accent h s calc(l - 10))`, which is the same colour, and `lighten()` has a plus
  there. `contrast()` and an `if` that depends on a colour are one more variable from `cssVariables()`. Leave out `@bg-base`,
  `@text-bg-base`, `@font` and `@font-heading`, which are such variables already.
- `url('@{baseUrl}/plugins/themes/harbour/fonts/…')` is the path from the LESS file: `url('../fonts/…')`. `woff2` is enough. Noto Sans,
  Noto Serif, Lato, Lora and Open Sans come with the default theme.
- `@fa-var-chevron-left` is the sign itself, `"\f053"`, with the mixin `.fa()` or the font `FontAwesome`. The classes `fa-…` are there
  only for `fa-search`, `fa-download` and `fa-times`: a theme with others in its views brings the style sheet of Font Awesome.
- Some variables and mixins of `lib/pkp/styles` that only the editorial pages used are gone. The build stops at the first
  that is missing: write its value. It gives the right line, but always `site.less` as the file, so search for the name.

### Templates and views

A view has the name of that of the default theme, e.g. `resources/views/components/footer/index.blade.php`. What one application has
in another way is there in `views-ojs`, `views-omp` and `views-ops`. The theme does not need these directories: a view in
its `resources/views` comes before all of its parent. Only a theme for several applications that differ has them too, and says so:

```php
public function views(): array
{
    return [$this->manifest->path('resources/views-'.config('pkp.app')), ...parent::views()];
}
```

| `templates/frontend/…` | `resources/views…/` of the default theme |
|---|---|
| `components/header`, `headerHead`, `footer` | `components/header/index` and `components/footer/index`. What is around them, the sidebar and the slots at the end are in `components/layout/index`, styles and scripts in `components/layout/assets`. The rest of the head is the same in all themes |
| `components/navigationMenu`, `navigationMenus/dashboardMenuItem`, `primaryNavMenu` | `components/menu/index`, `components/menu/link` |
| `components/skipLinks` · `breadcrumbs…` · `pagination` · `editLink` | `components/header/skip-links` · `breadcrumbs` · `pagination` · `edit-link` |
| `components/notification` · `components/highlights` | `components/messages` · `components/homepage-blocks/highlights` |
| `components/announcements`, `objects/announcements_list` · `announcement_summary` · `announcement_full` | `components/homepage-blocks/announcement`, `pages/announcements` · `components/announcement/summary` · `pages/announcement` |
| `pages/about`, `announcement`, `announcements`, `contact`, `submissions` | `pages/` with the same name |
| `pages/editorialMasthead` · `editorialHistory` | `pages/masthead` · `pages/masthead-history` |
| `pages/information`, `privacy`, `navigationMenuItemViewContent`, `aboutThisPublishingSystem` | `pages/text` |
| `pages/userLogin` · `userLostPassword` · `userRegister` with `registrationForm…` · `userRegisterComplete` | `auth/login` · `auth/lost-password` · `auth/register`, `auth/account-fields` · `auth/registered` |
| `pages/system-message`, `userConfirmActivation` · `orcidAbout` | `auth/message` · `pages/orcid` |
| `pages/indexSite` · `indexJournal`, `indexServer`, `index` | `pages/home` · `components/context-home` |
| `plugins/blocks/{name}/templates/block` | `components/sidebar/…`, around each `components/sidebar/block` |
| `plugins/generic/{name}/templates/…` | `vendor/{name of the plugin}/…`, with the name that the view has in the plugin |
| **OJS** `pages/article`, `objects/article_details` | `pages/article`, made of `components/metadata-blocks/…`, `components/work/…`, `components/comments/…` |
| `objects/article_summary` · `galley_link` · `issue_toc` · `issue_summary` · `latest_article` | `components/article/summary` · `galley-link` · `issue-toc` · `issue-summary` · `homepage-blocks/latest-articles` |
| `pages/issue` · `issueArchive` · `catalogCategory` · `search` · `components/categoryHeader` | `pages/issue` · `pages/issues` · `pages/category` · `pages/search` with `components/search-form` · `components/homepage-blocks/categories` |
| `pages/subscriptions` · `userSubscriptions` · `purchase…Subscription` · `components/subscriptionContact` | `pages/subscriptions` · `pages/my-subscriptions` · `subscriptions/subscribe` · `components/subscription-contact` |
| **OMP** `pages/book`, `objects/monograph_full` · `objects/chapter` | `pages/book` · `pages/chapter`, made of `components/book/…` |
| `objects/monograph_summary` · `components/monographList` · `components/authors` · `publicationFormats` · `downloadLink` | `components/book-summary` · `book-list` · `book/authors` · `book/files` · `book/file` |
| `pages/catalog` · `catalogCategory` · `catalogSeries` · `catalogNewReleases` · `search`, `searchForm_simple` | `pages/catalog` · `catalog-category` · `catalog-series` · `catalog-new-releases` · `search`, `components/search-form` |
| **OPS** `pages/preprint`, `objects/preprint_details` · `objects/preprint_summary` · `galley_link` | `pages/preprint` · `components/preprint-summary` · `components/galley-link` |
| `pages/preprints` · `sections` · `catalogCategory` · `components/archiveHeader`, `searchForm_archive` | `pages/preprints` · `pages/section` · `pages/category` · `components/archive-header` |

What a view can use is in its first lines, `@props`, and in the view of the default theme that calls it. All views have `$theme`.
`$frame` has the name, logo, addresses, menus, languages and the reader, see `Pkp\Core\Website\Frame`, but only the layouts, the header,
the footer, the menus and `pages/home` get it. To other views it has to be given like any prop.

| Smarty | Blade |
|---|---|
| `{include file="frontend/components/header.tpl"}` … `footer.tpl` | `<x-layout.basic :$head :title="…">` … `</x-layout.basic>`, or `<x-layout :$head>` for a page that has no title above it |
| `{include file="frontend/objects/article_summary.tpl" article=$a}` | `<x-article.summary :article="$a" />` |
| `{$x\|escape}` · `{$x}` | `{{ $x }}` · nothing prints without escaping: `<x-html :value="$x" />` |
| `{$x\|strip_unsafe_html}` · `{$t\|date_format:$f}` | `<x-html>`, `<x-title>` · `<x-date :value="$t" />` |
| `{translate key="a.b" n=$n}` | `{{ __('a.b', ['n' => $n]) }}` |
| `{url page="issue" op="archive"}` · `{$publicFilesDir}/{$logo.uploadName}` | The address that the view of the default theme has, e.g. `{{ $issue->url() }}`. Where there is a `$frame`, `{{ $frame->url('issue/archive') }}`, elsewhere `{{ url($context->path.'/issue/archive') }}` · `$frame->logo['url']` |
| `{$baseUrl}/plugins/themes/harbour/images/a.png` | `{{ route('pluginFile', ['name' => 'harbour', 'path' => 'images/a.png']) }}` for `dist/images/a.png`. A picture of the application, `{$baseUrl}/templates/images/…`, has to be brought along in the same way |
| `{if} {elseif} {else}` · `{foreach from=$l item=i} {foreachelse}` | `@if @elseif @else @endif` · `@forelse ($l as $i) @empty @endforelse` |
| `{assign}`, `{capture}` | `@php` for one value; better a prop or a slot |
| `$activeTheme->getOption('x')` | `$theme->option('x')` |
| `{load_menu name="primary"}` | `<x-menu :items="$frame->menu('primary')" />`. In a menu of your own an entry has `title`, `url` and `children`. Show it with `<x-menu.link>` or copy that: signing out is a form with a button, not a link |
| `{call_hook name="Templates::Article::Main"}` | `<x-slot-for name="work.main" />` |
| `{csrf}` · `{fbvElement}` | `@csrf` · `<x-system.input>`. `<x-system.form>` has both what a form needs and its token |

Titles and texts of a journal are HTML: `<x-html>`, `<x-title>` and `<x-text>` show only what is allowed. `{!! !!}` is never needed.

A theme whose code was not ported is not run. `upgrade` names it, and its journals are shown with the default theme.
