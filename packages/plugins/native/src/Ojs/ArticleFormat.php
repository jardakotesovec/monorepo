<?php

namespace NativeXml\Ojs;

use NativeXml\Format;

/** What only the files of journals have: issues, sections and galleys. */
final class ArticleFormat
{
    /** What can be in an element, as in Format. */
    public const array ELEMENTS = [
        ...Format::ELEMENTS,
        'article' => Format::WORK,
        'article_galley' => Format::REPRESENTATION,
        'issue' => ['articles', 'contextAbbreviation', 'contextName', 'contextPrimaryLocale', 'covers', 'date_notified', 'date_published', 'description', 'id', 'issue_galleys', 'issue_identification', 'last_modified', 'onlineIssn', 'open_access_date', 'printIssn', 'publisher', 'publisherLocation', 'sections'],
        'issue_file' => ['content_type', 'date_modified', 'date_uploaded', 'embed', 'file_name', 'file_size', 'file_type', 'original_file_name'],
        'issue_galley' => ['id', 'issue_file', 'label'],
        'issue_galleys' => ['issue_galley'],
        'issue_identification' => ['number', 'title', 'volume', 'year'],
        'publication' => [...Format::ELEMENTS['publication'], 'article_galley', 'issueId', 'issue_identification', 'onlineIssn', 'pages', 'printIssn', 'publisher'],
        'section' => ['abbrev', 'id', 'policy', 'title'],
        'sections' => ['section'],
    ];

    /** What a section does, in the files and here. */
    public const array SECTION_FLAGS = ['editor_restricted', 'meta_indexed', 'meta_reviewed', 'abstracts_not_required', 'hide_title', 'hide_author'];
}
