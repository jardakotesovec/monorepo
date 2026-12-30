<?php

namespace App\Oai;

use App\Models\PublicationFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Model;
use Pkp\Core\Oai\OaiFilter;
use Pkp\Core\Oai\OaiIdentifier;
use Pkp\Core\Oai\OaiNames;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Oai\OaiSource;

/** The formats in which readers get the current version of a book. A new version has formats of its own. */
final class FormatsForHarvesters implements OaiSource
{
    /** Before the number of the format in an identifier. */
    private const string NAME = 'publicationFormat';

    /** A correction does not change the submission. */
    private const string CHANGED = 'greatest(coalesce(publications.last_modified, submissions.last_modified), coalesce(submissions.last_modified, publications.last_modified))';

    public function names(): OaiNames
    {
        return new OaiNames(self::NAME);
    }

    public function live(Collection $presses, OaiFilter $filter): Builder
    {
        return PublicationFormat::query()
            ->select('publication_formats.*')->selectRaw(self::CHANGED.' as changed')
            ->with(['publication.submission.context', 'publication.section'])
            ->join('publications', 'publications.publication_id', 'publication_formats.publication_id')
            ->join('submissions', 'submissions.current_publication_id', 'publications.publication_id')
            ->where('publications.status', PublicationStatus::Published)
            ->where('publication_formats.is_available', true)
            ->where('publication_formats.is_approved', true)
            ->when($filter->identifier, fn (Builder $formats, OaiIdentifier $wanted) => $wanted->stage === null
                ? $formats->where('publication_formats.publication_format_id', $wanted->id)
                : $formats->whereRaw('1 = 0'));
    }

    /** @param PublicationFormat $format */
    public function record(Model $format): OaiRecord
    {
        return OaiRecord::live(self::identifier($format), $format->publication, $format);
    }

    public static function identifier(PublicationFormat $format): OaiIdentifier
    {
        return new OaiIdentifier(self::NAME, $format->id);
    }
}
