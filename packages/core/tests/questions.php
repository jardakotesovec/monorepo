<?php

use Pkp\Core\Activity\LogEvent;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Captcha\Captcha;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Decisions\AuthorFee;
use Pkp\Core\Decisions\DecisionKind;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Fields\FieldStore;
use Pkp\Core\Files\OwnsOneFile;
use Pkp\Core\Http\Requests\BulkEmailRecipientsRequest;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Http\Requests\Statistics\StatisticsRequest;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\ImportExport\Choices;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Operation;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Mail\AuthorMails;
use Pkp\Core\Notifications\NotificationKind;
use Pkp\Core\Oai\DublinCoreFormat;
use Pkp\Core\Oai\OaiSource;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Queries\FurtherFilters;
use Pkp\Core\Sitemap\SitemapSource;
use Pkp\Core\Submissions\StartQuestions;
use Pkp\Core\Usage\UsageTables;

/*
 * Everything that the core asks an application, and why it cannot know it, see docs/core-or-application.md. BorderTest compares it
 * with the code: a new question, or one more method of one that is there, fails until its reason stands here.
 *
 * Before you write one, look whether the application can hand over the value when it calls the core. From the second method on,
 * the sentence says why the first one does not answer it as well.
 *
 * With a sentence instead of methods it is no question to an application.
 */

return [
    ApplicationDefinition::class => [
        'casts' => 'Columns and numbers that a migration of the application has added belong to models of the core.',
        'context' => 'A journal, a press and a server have tables of their own, with the names of version 3.',
        'decisions' => 'The core records decisions, only a press has an internal review, and a server can only decline and reopen.',
        'fields' => 'Settings that only this application has are stored, checked and shown like the others.',
        'homepage' => 'Metadata and the page about the software link to the product, and each has another page.',
        'mailables' => 'The list of texts that a manager can change has the emails of the application, too.',
        'models' => 'The numbers in the assoc_type columns are fixed, and some stand for what only this application has.',
        'name' => 'People read the name of the product in messages, emails and exports.',
        'product' => 'The table of installed versions and other servers know the product by this name.',
        'relations' => 'Works of the core have issues, chapters or galleys, which the core must not name.',
        'representation' => 'Files, DOIs and visits point to what readers get, which is a galley or a publication format.',
        'section' => 'A section is a series in a press, in another table with other columns.',
        'stages' => 'Roles, tasks and the workflow go through the stages, and a server has only one.',
        'versionStages' => 'A server has one kind of version, others have those from the draft to the version of record.',
        'wizardSteps' => 'A server leads its authors through other steps, in another order.',
        'workPath' => 'The addresses of works are those of version 3, and emails, DOIs and exports need them.',
    ],

    AuthorFee::class => [
        'dueFor' => 'Asked where a decision is recorded. What an author owes comes from settings and payments that only journals have.',
    ],
    AuthorMails::class => [
        'submitted' => 'A server writes another email to an author who can post at once.',
        'published' => 'It confirms with an email of its own that something is posted, on another occasion.',
    ],
    ContextFeatures::class => [
        'of' => 'The interface leaves out what the context does not use. The core knows only the features that every context has.',
    ],
    CounterReports::class => [
        'all' => 'COUNTER has reports for articles and others for books, and each says which it offers.',
        'rows' => 'A press counts chapters and books, a journal articles: what is a row is not in the list of reports.',
        'describe' => 'The standard has other names for the parts of a book, and the numbers do not say them.',
    ],
    DecisionKind::class => [
        'like' => 'A press has decisions for its internal review, and lists and mails want to know which of the usual ones they resemble.',
    ],
    DoiItems::class => [
        'types' => 'Settings, addresses and lists have the types before there is a work, and chapters and issues are not in every application.',
        'of' => 'Only the application can go from a version to its galleys, chapters and formats. The core loops over the list.',
    ],
    DublinCoreFormat::class => [
        'elements' => 'What Dublin Core says of an article and of a book is a list of its own in each application. The core writes it.',
    ],
    FurtherFilters::class => [
        'rules' => 'Issues are a filter that only journals have, and the request checks it.',
        'options' => 'What there is to choose from is loaded only for the form, not with each request.',
        'apply' => 'It narrows the query of the core, which nobody but the application can do for its tables.',
    ],
    IdentifiedKinds::class => [
        'in' => 'The addresses of public identifiers and the change of all of them go through the tables of issues, chapters and formats.',
        'symbols' => 'Patterns such as %j.%v.%i are filled from things that the core does not know.',
    ],
    LogEvent::class => [
        'message' => 'A press writes events into the history that no other has, and each has a text.',
    ],
    NotificationKind::class => [
        'category' => 'Journals and plugins have notifications of their own, and users find them in a list.',
        'isListed' => 'Some are only sent as an email, whatever their category is.',
        'message' => 'What it says when it appears.',
        'label' => 'What it is called where users turn it off, which is another text than the message.',
    ],
    OaiSource::class => [
        'names' => 'Identifiers and sets of OAI are for ever, and each application had others in version 3.',
        'live' => 'A press has a record for each format, others for each work: only the query knows what is online.',
        'record' => 'From a row of this query to a record, for the few on one page of the answer.',
    ],
    PaymentKind::class => [
        'label' => 'The numbers in payment_type mean something else in each application.',
        'itemClass' => 'A payment is for an issue, a subscription or a file, which only the application knows.',
        'describe' => 'What was paid for, with the name of the thing and not only of its kind.',
        'contactIn' => 'Subscriptions have an address of their own to ask, other payments that of the context.',
    ],
    Release::class => [
        'waitsFor' => 'A scheduled article waits for its issue, which the core cannot name.',
        'copyrightDate' => 'The copyright can count from the day of the issue, also when nothing is scheduled.',
        'relations' => 'Lists load what the two others read once for all rows.',
    ],
    SettingsGroups::class => [
        'fields' => 'Which settings a context has, and on which form, differs from application to application.',
        'choices' => 'What there is to choose from is needed for the form, not when it is saved.',
    ],
    SitemapSource::class => [
        'paths' => 'The pages with lists of works are different: issues, a catalog, sections.',
    ],
    StartQuestions::class => [
        'answersOf' => 'What was answered, when the author comes back to the page.',
        'rules' => 'What a press asks at the start, edited volume or monograph, the core does not know. The request checks it before there is a submission.',
        'answers' => 'What is written into the submission has other names than the fields of the form.',
    ],
    UsageTables::class => [
        'references' => 'The log of visits has a column for the issue in a journal, and one for the chapter in a press.',
        'daily' => 'Where visits are added up: a table for issues or series is only in one application.',
        'counterColumns' => 'What COUNTER calls a request to a title is another sum for books than for articles.',
        'hasJats' => 'The statistics offer a column for it, and only journals have JATS to open. The tables say it only by a name of OJS.',
    ],
    WorkFacts::class => [
        'of' => 'What an article, a book and a preprint is, in the words of citations, search engines and registries.',
        'orcidType' => 'ORCID has an own word, and is asked without a work.',
        'relations' => 'Lists load what of() reads once for all rows.',
    ],
    WorkFiles::class => [
        'of' => 'What readers download is a galley here and the file of a format there, and in some it has to be bought.',
        'relations' => 'The search and the sitemap go through all works, and load what of() reads once for many.',
    ],

    BulkEmailRecipientsRequest::class => 'SendBulkEmailRequest extends it. An application answers nothing.',
    Captcha::class => 'The services for it are in the core. An application answers nothing.',
    Choices::class => 'Of Selection, which names it.',
    DecisionRules::class => 'The base of what a decision does. An application writes one only for a decision that no other has.',
    Export::class => 'The base of an export, also of those in plugins.',
    FieldStore::class => 'Fields that are kept in other tables, such as vocabularies. All of them are in the core.',
    Import::class => 'The base of an import, also of those in plugins.',
    ListRequest::class => 'A request that others extend. The core does not call it.',
    Operation::class => 'What Import and Export have in common.',
    OwnsOneFile::class => 'A sign on a model, with what it does with a new file. The core asks the owner of the file, not the application.',
    Selection::class => 'An export names what it is about, also one of a plugin. The core asks the export, not the application.',
    StatisticsRequest::class => 'A request that others extend. The core does not call it.',
];
