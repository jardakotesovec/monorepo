# The questions of the core, one by one

P47 went through everything that the core asks an application, to see what the application could say by itself when it calls the core. The reasons for each question are in [`questions.php`](../../packages/core/tests/questions.php), and a test keeps that list complete. This table says who asks and what came of it, on 29 December 2026.

**There were 70 questions: 20 methods of `ApplicationDefinition`, and 50 of 21 interfaces and classes. There are 62: 16, and 46 of 20.** Four of the eight that went were asked twice, one had its answer in the core already, one is said by the fields themselves now, one nobody in the core asked, and one, `StartQuestions::describe`, only told the browser what it knows. No question became an event.

## Where the answers are

| | |
|---|---|
| **Values and lists** | the definition: `JournalDefinition`, `PressDefinition`, `ServerDefinition` |
| **Answers that need code** | a class, named in `TopicServiceProvider`, one line for each. If a question has no line there, the class of the core answers it |

Four classes used to be named in the definition, and the core bound them from there: `JournalDefinition::authorFee()` named `Fees`, the core bound it as `AuthorFee`. Now `TopicServiceProvider` has the line `AuthorFee::class => Fees::class`, as for all others, and 57 lines are gone.

## The table

*Value*: a name, a number or a list that never changes. It costs a reader nothing, so it stays as it is. *Kept*: the core has to ask, the last column says why.

### `ApplicationDefinition`

| Method | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `name` | 13 files: head of the pages, feeds, OAI, install, upgrade, plugins | request, command | Open Journal Systems, … | value |
| `product` | version, upgrade, `User-Agent` of requests to others | command, request, job | `ojs2`, `omp`, `ops` | value |
| `homepage` | feeds, OAI, footer | request | three addresses | value |
| `context` | 50 files, 32 of the calls in migrations; models, files, addresses of the API | everywhere | `journals`, `presses`, `servers` | value |
| `section` | the models `Section` and `Context`, rules of requests | everywhere | `sections`, `series`, `sections` | value |
| `representation` | files, visits, search index, `Publication` | request, job | `Galley`, `PublicationFormat`, `Galley` | value |
| `workPath` | addresses in emails, comments, previews | request, job | `article/view`, `catalog/book`, `preprint/view` | value |
| `stages` | `WorkflowStage::configurable()`, and everybody asks that | everywhere | four, five, one | value |
| `decisions` | `CoreServiceProvider`, once | start | the usual ones, with an internal review, five | value: a list |
| `models` | `AssocType`, once | start | issues, chapters, nothing | value: a list |
| `relations`, `fields`, `casts` | `CoreServiceProvider`, `core:models` | start | what each adds to the models of the core | value: lists |
| `mailables` | `CoreServiceProvider`, once | start | eleven, one, three | value: a list |
| `versionStages` | numbers of versions, two requests, native XML | request | all, all, one | value |
| `wizardSteps` | the wizard, the check before submitting | request | the usual, the usual, four | value |
| `features` | – | – | – | **gone**: bound as `ContextFeatures`, see there |
| `startQuestions` | – | – | – | **gone**: bound as `StartQuestions` |
| `submissionFilters` | – | – | – | **gone**: bound as `FurtherFilters` |
| `authorFee` | – | – | – | **gone**: bound as `AuthorFee` |

### Works and what is said about them

| Question | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `WorkFacts::of` | `WorkMetadata` (heads of pages, OAI, citations, exports), `OrcidWork` | request, job | journal and issue; series; server | kept: many ask, for works that the core has found |
| `WorkFacts::orcidType` | ORCID, in three places | request, job | `journal-article`, none, `preprint` | kept: a value |
| `WorkFacts::relations`, `WorkFiles::relations` | lists of works: OAI, sitemap, search index | request, job | what `of()` reads | kept, see [tried](#tried-and-thrown-away) |
| `WorkFiles::of` | search index, sitemap, `WorkMetadata` | request, job | galleys, files of formats, galleys | kept: the search index is written by a job, where no application calls |
| `Release::waitsFor` | notices for editors and for authors | request | its issue, its date, its date | kept: a screen of the core has to say it |
| `Release::copyrightDate` | `DefaultRights`, for publishing, the form and `ResetRights` | request, job | that of the issue if the journal wants it; its date; its date | kept: the job goes through all versions by itself |
| `Release::relations` | lists of submissions, the form, `ResetRights` | request, job | the issue, nothing, nothing | kept, see [tried](#tried-and-thrown-away) |
| `DublinCoreFormat::elements` | itself, when it writes a record | request | a list in each | kept: a protocol. The application lists, the core writes |
| `OaiSource::names`, `live`, `record` | `OaiRepository`, `OaiRecords`, `Tombstones` | request, listener | articles, formats, preprints | kept: a protocol |
| `SitemapSource::paths` | `ContextSitemap`, once | request | issues; catalog, series, chapters; one list | kept: the core puts the file together, and one method with one list is as short as an event |

### Identifiers

| Question | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `DoiItems::types` | `DoiSettings`, and everybody asks that | request, job | four, four, two types | kept: settings and lists need them before there is a work |
| `DoiItems::of` | five classes of the core, and a listener of OJS and of OMP | request, listener | a plain list for a version | kept: P45 tried it without, with 412 lines more |
| `IdentifiedKinds::in` | addresses of identifiers, whether one is free, clearing all | request | five, four, three kinds | kept: the core goes through all tables to see whether an identifier is taken |
| `IdentifiedKinds::symbols` | `Pattern::fill()` | request, listener | what `%j`, `%v` and others stand for | kept: a manager writes the pattern, and the core fills it |
| `IdentifiedKinds::address` | nobody in the core, only the plugins Crossref and DataCite of OJS | job | the page of the article, chapter, galley | **gone**: a method of the application, which these plugins call |

### Work on submissions

| Question | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `DecisionKind::like` | `Decisions::like()` for lists, rules and statistics; one mail, two rules and the API directly | request, job | –, for the internal review, – | kept: a case of an enum answers it, in the line beside it |
| `AuthorFee::dueFor` | `PossibleDecision::fee()`, once | request | `Fees`, nothing, nothing | kept: money, and asked while a decision is recorded |
| `AuthorMails::submitted`, `published` | the listener `TellAuthors`, once each | request, command | the usual, the usual, those of a server | kept: with a listener of its own, a server would have to repeat who gets copies and who has turned mails off |
| `ReviewGuidelines::of` | `OwnReviewResource`, once | request | the usual, those for the internal review, the usual | **gone**: the resource chooses by the stage, which the core has |
| `StartQuestions::rules`, `answers`, `answersOf` | the first page of the wizard: checking, saving, coming back | request | –, monograph or edited volume, – | kept, see [below](#one-that-was-right-to-keep-monograph-or-edited-volume) |
| `FurtherFilters::rules`, `options`, `apply` | lists of submissions, DOIs and statistics | request | issues, –, – | kept: three lists of the core take the same filter. As a `SubmissionFilter` of plugins it would have another name in the API |
| `LogEvent::message` | `ActivityLog` | request, job | –, events of formats, – | kept: a case of an enum |

### Settings, notifications, payments

| Question | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `ContextFeatures::of` | `MeResource`, once | request | payments; payments and sales; the usual | kept: the interface asks for everything at once |
| `SettingsGroups::fields`, `choices` | the address `settings/{group}`: which there are, showing one | request | the common ones and their own | kept: with an address of its own for each group, each application would have to repeat the common ones |
| `SettingsGroups::rules` | the same address, saving | request | patterns of DOIs, the payment method, a code of ONIX, no subscriptions | **gone**: a field has its rules in the definition, and the core knows the payment methods |
| `NotificationKind::category`, `isListed`, `message`, `label` | sending and showing notifications, preferences | request, job | news about issues, –, – | kept: plugins have such enums, too |
| `PaymentKind::label`, `itemClass`, `describe`, `contactIn` | `CompletedPayment`, the mails, `AnnouncePayment`; `label` only the PayPal plugin and the themes | request | ten kinds, one, – | kept: money. `contactIn` could be handed over, but by four callers, one of them the shared plugin for PayPal, which does not know it |

### Usage

| Question | Who asks | When | OJS, OMP, OPS | Result |
|---|---|---|---|---|
| `UsageTables::references`, `daily`, `counterColumns` | the job that counts a log | job | tables with issues, with series and chapters, neither | kept: P45 tried it, and no task got shorter |
| `UsageTables::hasJats` | the table of statistics as a file, once | request | yes, no, no | kept: a value |
| `CounterReports::all`, `rows`, `describe` | the addresses for libraries, the report as a file | request | articles, books and chapters, preprints | kept: a protocol. `rows()` is written as we want it: the application calls `CounterNumbers` |

What `questions.php` lists with a sentence instead of methods is no question to an application, and did not change.

## Before and after

Counted are the files to open, the one with the question included, until one has read the answer.

### 1. Which symbols may the pattern for the DOIs of chapters have?

Before, five files. The field was in the definition, but another place had rules that replaced those of the field:

```php
// PressDefinition
Field::string('doi_chapter_suffix_pattern'),
// UpdateContextSettingsRequest
...app(SettingsGroups::class)->rules($group->name, $this->context()),
// SettingsGroups, then TopicServiceProvider, then SettingsOfPresses
'dois' => array_fill_keys(['doiPublicationSuffixPattern', 'doiChapterSuffixPattern', /* … */], ['nullable', 'string', 'max:255', new DoiSuffixPattern('pxmcfs')]),
```

Now one. The rule is where the field is, as with every other field:

```php
Field::string('doi_chapter_suffix_pattern')->rules('max:255', new DoiSuffixPattern('pxmcfs')),
```

Which symbols there are differs in each application, so each has these fields in its definition, as it had `enabled_doi_types` before. The choice of a payment method was written twice, the same in OJS and OMP. It is in the core now.

### 2. What does an internal reviewer read?

Before, four files: `OwnReviewResource`, the class `ReviewGuidelines` of the core, the line in `TopicServiceProvider`, `GuidelinesOfPresses`. Now it stands where the page of the reviewer is put together:

```php
return $this->stage_id === WorkflowStage::InternalReview ? $context->getAttribute('internal_review_guidelines') : $context->review_guidelines;
```

The core knows the stage, its files and its rounds already. The field stays in `PressDefinition`, as only a press has this stage.

### 3. Where does the DOI of an issue lead?

Before, four files: `JournalXml` of the Crossref plugin, the interface `IdentifiedKinds`, `TopicServiceProvider`, `KindsOfJournals`. Now two:

```php
app(IdentifiedKinds::class)->address($issue, $this->journal)     // before
KindsOfJournals::address($issue, $this->journal)                 // now
```

Code of OJS asked the core to ask OJS, and in the core nobody wanted to know it. A plugin for several applications has a directory for each, `src/Ojs`, where it can name such a class.

### One that was right to keep: monograph or edited volume?

Only OMP asks this when a submission starts, so it looks like something for OMP alone. But it is asked in the middle of a page of the core, which has the languages, the sections and the role of the author. The core calls three short methods, one for each moment of this page:

```php
final class AskForWorkType extends StartQuestions
{
    public function rules(ApiRequest $request): array           // it is sent: one of them has to be chosen
    public function answers(ApiRequest $request): array         // it is saved, together with the submission
    public function answersOf(Submission $submission): array    // the author comes back
}
```

Whoever wants to know what OMP asks at the start reads this one file. Without the question, OMP would need an own copy of the page, of the request that checks it and of the address that saves it, and a repair in the core would not reach them.

## Tried and thrown away

- **`relations()` of `Release`.** Laravel can load a relation for all models of a list as soon as the first one asks (`withRelationshipAutoloading()`). Tried with the lists of submissions and `ResetRights`: 14 lines less, one question less, and 265 tests passed. Not taken: in these lists Laravel then no longer reports a relation that somebody has forgotten to load, `issue` is loaded in a place that does not name it, and `WorkFacts` and `WorkFiles` would still need their lists, because `WorkMetadata` is also made for a single work. That is two ways instead of one. Now the list stands below the method that reads it.

Only thought through:

- **`CounterReports::describe()` as a part of the rows.** The same code in the same class, and rows without numbers would be described, too.
- **`FurtherFilters` through `Extensions::add()`, as the filters of plugins.** These have the name of their plugin in the API and all their choices in each request. For issues there would have to be two exceptions.
- **`SitemapSource` as an event.** One class either way, and an event is a name for ever.
- **`StartQuestions`** with an address of OMP, see above.
