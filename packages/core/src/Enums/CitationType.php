<?php

namespace Pkp\Core\Enums;

/** What a reference is, in the terms of Crossref and OpenAlex. */
enum CitationType: string
{
    case Book = 'book';
    case BookChapter = 'book-chapter';
    case BookPart = 'book-part';
    case BookSection = 'book-section';
    case BookSeries = 'book-series';
    case BookSet = 'book-set';
    case BookTrack = 'book-track';
    case Component = 'component';
    case Database = 'database';
    case Dataset = 'dataset';
    case Dissertation = 'dissertation';
    case EditedBook = 'edited-book';
    case Editorial = 'editorial';
    case Erratum = 'erratum';
    case Grant = 'grant';
    case Journal = 'journal';
    case JournalArticle = 'journal-article';
    case JournalIssue = 'journal-issue';
    case JournalVolume = 'journal-volume';
    case Letter = 'letter';
    case Libguides = 'libguides';
    case Monograph = 'monograph';
    case Other = 'other';
    case Paratext = 'paratext';
    case PeerReview = 'peer-review';
    case PostedContent = 'posted-content';
    case Preprint = 'preprint';
    case Proceedings = 'proceedings';
    case ProceedingsArticle = 'proceedings-article';
    case ProceedingsSeries = 'proceedings-series';
    case ReferenceBook = 'reference-book';
    case ReferenceEntry = 'reference-entry';
    case Report = 'report';
    case ReportComponent = 'report-component';
    case ReportSeries = 'report-series';
    case Retraction = 'retraction';
    case Review = 'review';
    case Standard = 'standard';
    case SupplementaryMaterials = 'supplementary-materials';
}
