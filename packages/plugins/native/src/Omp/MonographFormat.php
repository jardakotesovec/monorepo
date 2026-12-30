<?php

namespace NativeXml\Omp;

use App\Models\Chapter;
use NativeXml\Format;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;

/** What only the files of presses have: series, chapters and publication formats. */
final class MonographFormat
{
    /** What can be in an element, as in Format. */
    public const array ELEMENTS = [
        ...Format::ELEMENTS,
        'Product' => ['*'],
        'chapter' => ['abstract', 'chapterAuthor', 'id', 'pages', 'submission_file_ref', 'subtitle', 'title'],
        'chapters' => ['chapter'],
        'monograph' => Format::WORK,
        'publication' => [...Format::ELEMENTS['publication'], 'chapters', 'codeType', 'codeValue', 'publication_format', 'publisher', 'series'],
        'publication_format' => [...Format::REPRESENTATION, 'Product'],
        'series' => ['description', 'id', 'onlineIssn', 'path', 'printIssn', 'sequence', 'subtitle', 'title'],
    ];

    /** What a press has beyond the format, for PluginFields. */
    public const array FURTHER_FIELDS = [
        Chapter::class => ['publication_date', 'license_url', 'has_page'],
        Publication::class => ['chapter_license_url'],
        Series::class => ['prefix', 'sort_option'],
        Submission::class => ['has_chapter_dates'],
    ];

    /** Name of the note with the number of the chapter for which one was written: the same in an earlier version. */
    public const string SOURCE_CHAPTER = 'omp-source-chapter';
}
