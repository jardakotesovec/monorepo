<?php

namespace NativeXml;

use App\Enums\FileStage;
use App\Enums\WorkflowStage;

/** What things are called in the files. */
final class Format
{
    /** Name of the note with what the contributor roles of the journal mean, by their numbers: "4=AUTHOR 5=TRANSLATOR". */
    public const string ROLES = 'ojs-contributor-roles';

    public const string NAMESPACE = 'http://pkp.sfu.ca';

    public const string SCHEMA = 'native.xsd';

    /** Files that belong to a review or a discussion are not in the format, because neither of those is. */
    public const array FILE_STAGES = [
        'submission' => FileStage::Submission,
        'final' => FileStage::CopyeditingDraft,
        'copyedit' => FileStage::Copyedited,
        'proof' => FileStage::Galley,
        'production_ready' => FileStage::ProductionReady,
        'dependent' => FileStage::Dependent,
    ];

    public const array STAGES = [
        'submission' => WorkflowStage::Submission,
        'externalReview' => WorkflowStage::Review,
        'editorial' => WorkflowStage::Copyediting,
        'production' => WorkflowStage::Production,
    ];

    /** Texts of a version, in the order of the format, by attribute. The title comes before them. */
    public const array TEXTS = [
        'prefix' => 'prefix',
        'subtitle' => 'subtitle',
        'abstract' => 'abstract',
        'plain_language_summary' => 'plainLanguageSummary',
        'data_availability' => 'dataAvailability',
        'funding_statement' => 'fundingStatement',
        'coverage' => 'coverage',
        'type' => 'type',
        'source' => 'source',
        'rights' => 'rights',
    ];

    /** Lists of terms, by attribute: the element around them and that of each. */
    public const array TERMS = [
        'keywords' => ['keywords', 'keyword'],
        'supporting_agencies' => ['agencies', 'agency'],
        'disciplines' => ['disciplines', 'discipline'],
        'subjects' => ['subjects', 'subject'],
    ];

    /** Texts about a file, by attribute. */
    public const array FILE_TEXTS = [
        'creator' => 'creator',
        'description' => 'description',
        'name' => 'name',
        'publisher' => 'publisher',
        'source' => 'source',
        'sponsor' => 'sponsor',
        'subject' => 'subject',
    ];

    /** Attributes of a file with a single value here => in the files. */
    public const array FILE_VALUES = [
        'caption' => 'caption',
        'copyright_owner' => 'copyright_owner',
        'creation_date' => 'date_created',
        'credit' => 'credit',
        'language' => 'language',
        'terms' => 'terms',
    ];

    /** What can be in an element, in files of OJS 3.3 to 3.6. In all others there is only text. */
    public const array ELEMENTS = [
        'affiliation' => ['name'],
        'agencies' => ['agency'],
        'agency' => ['identifier', 'name', 'source'],
        'article' => ['id', 'publication', 'submission_file'],
        'article_galley' => ['id', 'name', 'remote', 'seq', 'submission_file_ref'],
        'author' => ['affiliation', 'biography', 'contributor_roles', 'country', 'email', 'familyname', 'givenname', 'orcid', 'rorAffiliation', 'url'],
        'authors' => ['author'],
        'citations' => ['citation'],
        'contributor_roles' => ['contributor_role_id'],
        'cover' => ['cover_image', 'cover_image_alt_text', 'embed'],
        'covers' => ['cover'],
        'discipline' => ['identifier', 'name', 'source'],
        'disciplines' => ['discipline'],
        'file' => ['embed', 'href'],
        'issue' => ['articles', 'contextAbbreviation', 'contextName', 'contextPrimaryLocale', 'covers', 'date_notified', 'date_published', 'description', 'id', 'issue_galleys', 'issue_identification', 'last_modified', 'onlineIssn', 'open_access_date', 'printIssn', 'publisher', 'publisherLocation', 'sections'],
        'issue_file' => ['content_type', 'date_modified', 'date_uploaded', 'embed', 'file_name', 'file_size', 'file_type', 'original_file_name'],
        'issue_galley' => ['id', 'issue_file', 'label'],
        'issue_galleys' => ['issue_galley'],
        'issue_identification' => ['number', 'title', 'volume', 'year'],
        'keyword' => ['identifier', 'name', 'source'],
        'keywords' => ['keyword'],
        'languages' => ['language'],
        'publication' => ['abstract', 'agencies', 'article_galley', 'authors', 'citations', 'contextAbbreviation', 'contextName', 'contextPrimaryLocale', 'copyrightHolder', 'copyrightYear', 'coverage', 'covers', 'dataAvailability', 'disciplines', 'fundingStatement', 'id', 'issueId', 'issue_identification', 'keywords', 'languages', 'licenseUrl', 'onlineIssn', 'pages', 'plainLanguageSummary', 'prefix', 'printIssn', 'publisher', 'publisherLocation', 'rights', 'source', 'subjects', 'subtitle', 'title', 'type'],
        'rorAffiliation' => ['name', 'ror'],
        'section' => ['abbrev', 'id', 'policy', 'title'],
        'sections' => ['section'],
        'subject' => ['identifier', 'name', 'source'],
        'subjects' => ['subject'],
        'submission_file' => ['creator', 'description', 'file', 'id', 'name', 'publisher', 'source', 'sponsor', 'subject', 'submission_file_ref'],
    ];

    /** What a section does, in the files and here. */
    public const array SECTION_FLAGS = ['editor_restricted', 'meta_indexed', 'meta_reviewed', 'abstracts_not_required', 'hide_title', 'hide_author'];
}
