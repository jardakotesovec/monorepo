# How the applications use the core

One repository with three Laravel applications and the packages that they require:

    apps/ojs                     OJS: its own .env, database, routes, lang, plugins, public
    apps/omp                     OMP, the same
    apps/ops                     OPS, the same
    packages/core                Pkp\Core\…, what they have in common
    packages/default-theme       the default theme of all three: views, views-ojs, views-omp, views-ops
    packages/eidos               the usual theme of OJS, and only for OJS
    packages/galleys             Pkp\Galleys\…, required by OJS and OPS only: a press has publication formats
    packages/review-export       Pkp\ReviewExport\…, required by OJS and OMP only: nobody reviews on a server
    packages/plugins             plugins for more than one application, what differs in src/Ojs, src/Omp, src/Ops
    lib/ui-library               the components and pages of the editorial interface

**In one sentence:** the core has concrete final classes and never names an application; an application says in one class what it
is, and writes the rest as an ordinary Laravel application that calls the core.

## Start here

1. The definition: `apps/ojs/app/JournalDefinition.php`, `apps/omp/app/PressDefinition.php`, `apps/ops/app/ServerDefinition.php`. Names, tables,
   stages, decisions, and the relations and fields that it adds to models of the core. Where the core asks something that needs code,
   the class with the answer is in `Providers/TopicServiceProvider.php` beside it.
2. `routes/api.php` of the application: which topics of the core it takes in, and what it does itself.
3. Its provider: listeners, `Extensions::add()`, slots.

Before you add something: [core or application?](core-or-application.md)

Core and applications have the same directories (`Actions`, `Models`, `Policies`, `Http/Resources` …). Not in the `app` of an application? Then it is
in `packages/core/src`, and galleys are in `packages/galleys/src`. The core calls a journal, press or server a **context**, a section or series a **section**, a galley or format a
**representation**, an article, book or preprint a **work**. Import with the name you know: `use Pkp\Core\Models\Context as Press;`.

## Three ways to differ, and no fourth

| | Way | When | Example |
|---|---|---|---|
| 1 | **Say it** in the definition, or with a class in `TopicServiceProvider` if it needs code | the core needs the answer | `stages()`, `relations()`; `WorkFacts`, `AuthorFee` |
| 2 | **Do it**: own route, controller, action that call actions of the core | the application behaves differently | `PublishArticle`, `BookVersionController`, `PreprintVersionController` |
| 3 | **Add it**: an event, `Extensions::add()`, a slot. The same door as for plugins | something should happen or appear besides | `RequireGalley`, `Website/MenuItems/Catalog` of OMP |

A relation is written in the model that the application owns, `Chapter::of(Publication $publication)`, and the definition gives it its
name. Everybody writes `$publication->chapters`. `php artisan core:models`, run by Composer, tells the IDE and PHPStan about it.

## Rules

1. **One direction.** The core names no `App\`, no table, product or word of one application. What is left is in `packages/core/tests/leftovers.php`, whose numbers may only shrink. *BorderTest*; it reads PHP, not the texts in `lang`
2. **Classes of the core are final**, except the few that are made for extending. *BorderTest*
3. **The definition lists**: no condition, no query. *ApplicationTest.* Who has a constructor gets it there; `current()` is for those without one: models, enums, migrations, views, and also requests, resources and a few others. At most 20 methods, 16 now. *BorderTest*
4. **A question of the core returns a value and has at most three methods.** What returns nothing is an event. *BorderTest* (`NotificationKind`, `PaymentKind` and `UsageTables` have four; `FurtherFilters` has one that returns nothing.) Each question and each of its methods has its reason in `packages/core/tests/questions.php`. *BorderTest*
5. **If the core does not need the answer, it does not ask.** Then it is way 2. *Nothing checks this.*
6. **Events of the core fire inside the transaction.** A listener refuses with `StateConflict`. *ApplicationTest* tries it with publishing; for the other events nothing checks it. Those that only tell something (an email was asked for, a page is being put together) have no transaction.
7. **A table has one owner.** Whoever adds a column does it in a migration of its own. The file name of a migration never changes, also when the file moves. *BorderTest* compares the names with `packages/core/tests/names.php`; that a table has one owner nothing checks.
8. **Names of the core are for ever**: classes, events, slots, routes, fields. An unknown slot, event or contract throws. A plugin for all applications names only `Pkp\Core`. *BorderTest* with `names.php` for events, contracts, slots; its other test for the plugins in `packages/plugins`, and `reading-time` among the tests of the core. Names of routes, fields and other classes are not compared.
9. **Share the work, not the decision.** What is the same in every application that needs it is in the core, what is special in the application, see [core or application?](core-or-application.md) A change of the core is one commit, with the tests of all applications. *Nothing checks this*; `php packages/core/bin/shared-or-not.php` shows what to think about.
10. **A topic keeps to its folders and names** (`Review` in the path). *Nothing checks this.*

What watches over them, in every application:

| | |
|---|---|
| `packages/core/tests/BorderTest.php` | rules 1 to 4, 7 and 8 as far as said there; runs with the tests of each application |
| `ChecksApplication`, used by `tests/Feature/ApplicationTest.php` | the tables and columns that the core reads exist, decisions fit the stages, the definition only lists, every text that PHP names in `__()` and every notification exists, a listener can refuse a publication, one work goes from the submission to a reader, no address answers with an error 500, every address of the API says who may use it, everything that a controller asks for is answered (`TopicServiceProvider`), all plugins together leave the pages standing |
| `AcrossApplicationsTest` of OJS | texts that the core names outside of `__()`, as enums do, and that only OJS has |
| `composer analyse` | the application, then the core by itself with the tables of this application: `->issue` in the core is an error |
| the build of the interface | stops for a message without a text, in a module that this application shows |
| `packages/core/tests/browser/run.sh` | one journey in a real browser: opens the menu of each role, saves the settings, brings a work from its author through reviews, copyediting and production to its readers, each part as the one whose task it is, works in a second language, administers the site. Fails for each answer from 400 on, each error of a script, a text without a translation and a title without words. It does not see a wrong word or a list that should not be there |
| `ApplicationTest` of OJS | `PublishPublication` is used only where the issue is looked after |

## I want to … → here

| I want to … | It goes here |
|---|---|
| know what a press is | `PressDefinition.php`, then its `routes/` |
| add a field to a chapter | `Chapter::fields()`, form and view in `apps/omp` |
| add a field for one application to a version, a series, a submission (what holds for all versions of a book is a field of the submission) | `fields()` of its definition; a real column: `casts()` and a migration there |
| add a field for all | `fields()` of the model in the core |
| change the galleys of articles and preprints | `packages/galleys`. What only journals have, such as the galley that the text editor makes, is in OJS |
| add a relation to a model of the core | `X::of()` in the own model, one line in `relations()` |
| change when or how something is published | `PublishArticle`, `BookVersionController`, `PreprintVersionController` |
| change what a new version copies | `ContentsOfVersion::copy()` of the application |
| ask for something before publishing | for all: `PublishingCheck`; for one: `check()` of its controller (`ArticlePublishingController`, `BookVersionController`, `PreprintVersionController`), into the same `ProblemList`; a plugin: the event `CheckingPublication` |
| change the stages, the kinds of versions, the steps of the wizard | `stages()`, `versionStages()`, `wizardSteps()` |
| add a decision | `decisions()`; a new kind is a class in `app/Decisions` |
| change a rule of the review for all / for one | `packages/core` / an own route and action. If that is not enough: [take the topic out](#one-topic) |
| allow somebody more than the core does | `Gate::before`, as `apps/ops/app/Access/Posting.php` |
| forbid something of the core | a listener that throws `StateConflict` |
| add a page or change an address for readers | controller and route of the application, the view in each theme: `packages/default-theme` (`views` for a page that all three show, `views-ojs`, `views-omp`, `views-ops` for others), for OJS also `packages/eidos` |
| let a menu of the website link to it | a `MenuItemType` |
| say something in other words | the same key in `lang` of the application |
| set up a new context differently | `database/data/*.php` of the application |
| change tabs and screens of the editorial interface | `resources/js/editorial/definition.js` (instead of something), `extend.js` (besides), own screens beside them |
| add a field to a form of settings | the name in `fields()` of the class `SettingsOf…`, the field in `resources/js/editorial/settingsFields.js` |
| add a tab to the settings | `settingsTabs` in `resources/js/editorial/definition.js` |
| add a page to the editorial interface | `routes.js` and `menu.js` there; a new first part of its address in `$pages` of `routes/web.php` |
| do something for every application | the core or a plugin, then the tests of all |

## Running it

    cd apps/omp && composer install && cp .env.example .env && php artisan key:generate
    php artisan omp:upgrade --force           # on a copy of a database of OMP 3.6; ops:upgrade, ojs:upgrade
    (cd ../.. && npm ci && npm run build:omp) # build:ojs, build:ops
    php artisan serve --port=7107

    sh tests/run.sh                           # all tests, in parallel; the database is in phpunit.xml and is emptied
    composer analyse
    sh ../../packages/core/tests/browser/run.sh           # makes a database <that database>_browser

`.env` of each application names a database of its own. Playwright needs a browser: `npx playwright-core install chromium-headless-shell`, or its path in `CHROME`.
`php artisan omp:install` and `ops:install` install an empty press or server, see [Running the application](refactor/operation.md).

## Leaving the core

Both ways were done once in a copy, with nothing that is not in git. No class changes its name, and plugins do not notice.

### The whole application

Done with OMP and a copy of its upgraded database: 99 seconds, without the thinking. Later done again with OPS by somebody else, from these lines alone: 20 seconds until it was built, then the same checks passed. Tests (43), both analyses, linter, build and
journey passed; the style sheet was the same byte for byte.

    app=omp; core=$PWD; new=/path/to/new; mkdir -p $new/lib/ui-library
    git ls-files apps/$app | tar cf - -T - | tar xf - -C $new --strip-components 2
    git ls-files docs packages package.json package-lock.json vitest.config.js .editorconfig .eslintrc.cjs .prettierignore | tar cf - -T - | tar xf - -C $new
    (cd lib/ui-library && git ls-files | tar cf - -T -) | tar xf - -C $new/lib/ui-library      # or as a submodule
    cd $new
    perl -pi -e 's#\.\./\.\./(?=packages|docs|apps)##g' composer.json composer.lock phpstan.neon phpunit.xml $(grep -rl "'\.\./\.\./" tests --include=*.php)
    perl -pi -e "s#'\.\./\.\./packages#'./packages#" vite.config.*.js
    perl -pi -e "s#apps/(\*|$app)/##g" package.json vitest.config.js lib/ui-library/tailwind.config.js packages/eidos/resources/css/tailwind.css

1. In `package.json`: `build:omp` becomes `build`; the other builds go. In the patterns of `lint`, `format` and `lint-staged`, `apps/*` is `.`
   now, and `lint-staged` calls `vendor/bin/pint`. What looks at all applications goes too: `texts.test.js`,
   `applications.test.js` and `border.test.js` below `packages/core/resources/js`.
2. `composer install && npm ci && npm run build`.
3. `.env` to a copy of the database. `php artisan migrate:status` has to show nothing pending: the migrations have kept their names.
4. Tests, `composer analyse`, the journey.
5. In the old repository: delete `apps/omp` and `build:omp`.

Afterwards it is one Laravel application. `chapters()` can move into `Publication`, unused code can go; nothing of this is urgent. What it
costs: about 58,000 lines of PHP and the library to look after, and every later repair of the core has to be carried over by hand.

OJS leaves in the same way, without `AcrossApplicationsTest`. Tried when it had moved to `apps/ojs`: its other 2,309 tests and both
analyses passed, and the scripts and styles were built as before. OMP was tried again then: all 592 tests. And once more at the end
(P40, 30 December 2026), from these lines alone: 17 seconds for `composer install`, 615 tests, 68 of the scripts, both analyses, nothing
pending, and a journey over 359 pages and tabs without a problem. The files of the default theme had the same names with the same hashes as here.

### One topic

Done with the review, in the copy of OMP from above: 147 classes, 27 seconds, then one answer of the API was changed there. The same number
of tests passed, and no class of the topic came from the core any more. The same again with P40: 154 classes, 616 tests.

1. Copy the classes to `apps/omp/core/`, with the same paths below `src` and the same namespace:
   `find . -path '*Review*' -name '*.php' | grep -v Preview`.
2. `composer.json`, first in `autoload.psr-4`: `"Pkp\\Core\\": "core/"`. Then `composer dump-autoload`. It warns of each class that is there
   twice, "the first will be used": this is the list of what has left.
3. Copy `packages/core/routes/api/review.php` to `routes/api/`. In `routes/api.php` take `review` out of the list of areas and require the copy. `php artisan route:list` says the same as before.
4. Copy the migrations of the topic (6) with the same names. New columns come in new migrations.
5. `core` into the paths of `phpstan.neon`. It says when a signature does not fit any more. One trait is then reported as unused, because only the core uses it: ignore it.
   Since the classes are analysed with those of OMP, `event_type` of an entry of the log has only the kinds that OMP adds, and two comparisons in `ReviewerAnonymity` are reported as well. They work; ignore them too.
6. The tests of OMP. Those of the others are not touched, because the core is not.

- **What stays shared:** the names and signatures that the rest of the core uses. Behaviour, answers and columns are free.
- **What was not tried:** the screens. The review has 109 files in `lib/ui-library`; replacing its page in `routes.js` and its parts through `definition.js` is possible, but nobody did it for a topic of this size.
- **Later migrations** of the core for the topic still reach OMP. An empty one with the same name keeps them out.
- Take a whole topic, never single files, or it is the overriding of lib/pkp again.
