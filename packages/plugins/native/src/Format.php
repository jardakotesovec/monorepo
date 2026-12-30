<?php

namespace NativeXml;

use Illuminate\Support\Str;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Section;

/**
 * What things are called in the files, as far as it is the same for all applications. What else can be in an element is in
 * the Format of each.
 */
final class Format
{
    /** Name of the note with what the contributor roles of the context mean, by their numbers: "4=AUTHOR 5=TRANSLATOR". */
    public const string ROLES = 'ojs-contributor-roles';

    public const string NAMESPACE = 'http://pkp.sfu.ca';

    public const string SCHEMA = 'native.xsd';

    /** Files that belong to a review or a discussion are not in the format, because neither of those is. */
    public const array FILE_STAGES = [
        'submission' => FileStage::Submission,
        'final' => FileStage::CopyeditingDraft,
        'copyedit' => FileStage::Copyedited,
        'proof' => FileStage::Representation,
        'production_ready' => FileStage::ProductionReady,
        'dependent' => FileStage::Dependent,
    ];

    public const array STAGES = [
        'submission' => WorkflowStage::Submission,
        'internalReview' => WorkflowStage::InternalReview,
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

    /** What can be in an element, in files of version 3.3 to 3.6. In all others there is only text. `['*']` is anything. */
    public const array ELEMENTS = [
        'affiliation' => ['name'],
        'agencies' => ['agency'],
        'agency' => ['identifier', 'name', 'source'],
        'author' => ['affiliation', 'biography', 'contributor_roles', 'country', 'email', 'familyname', 'givenname', 'orcid', 'rorAffiliation', 'url'],
        'authors' => ['author'],
        'citations' => ['citation'],
        'contributor_roles' => ['contributor_role_id'],
        'cover' => ['cover_image', 'cover_image_alt_text', 'embed'],
        'covers' => ['cover'],
        'discipline' => ['identifier', 'name', 'source'],
        'disciplines' => ['discipline'],
        'file' => ['embed', 'href'],
        'keyword' => ['identifier', 'name', 'source'],
        'keywords' => ['keyword'],
        'languages' => ['language'],
        'publication' => ['abstract', 'agencies', 'authors', 'citations', 'contextAbbreviation', 'contextName', 'contextPrimaryLocale', 'copyrightHolder', 'copyrightYear', 'coverage', 'covers', 'dataAvailability', 'disciplines', 'fundingStatement', 'id', 'keywords', 'languages', 'licenseUrl', 'plainLanguageSummary', 'prefix', 'publisherLocation', 'rights', 'source', 'subjects', 'subtitle', 'title', 'type'],
        'rorAffiliation' => ['name', 'ror'],
        'subject' => ['identifier', 'name', 'source'],
        'subjects' => ['subject'],
        'submission_file' => ['creator', 'description', 'file', 'id', 'name', 'publisher', 'source', 'sponsor', 'subject', 'submission_file_ref'],
    ];

    /** What a galley or a publication format has in the files of every application. */
    public const array REPRESENTATION = ['id', 'name', 'remote', 'seq', 'submission_file_ref'];

    /** What a work has. */
    public const array WORK = ['id', 'publication', 'submission_file'];

    /** The type of an identifier beside the DOI. Version 3 takes the name of the setting for it: "other::urn". */
    public static function typeOf(Field $identifier): string
    {
        return Str::after($identifier->storageName, 'pub-id::');
    }

    /** What a section is called in the files. The language must not depend on who writes the file. */
    public static function nameOf(Section $section, string $primaryLocale): string
    {
        [$abbreviation, $title] = [$section->getAttribute('abbreviation'), $section->title];

        return (string) ($abbreviation->in($primaryLocale) ?? $abbreviation->best($primaryLocale)
            ?? $title->in($primaryLocale) ?? $title->best($primaryLocale));
    }
}
