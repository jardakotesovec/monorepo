<?php

namespace App\Oai;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Oai\OaiFilter;
use Pkp\Core\Oai\OaiIdentifier;
use Pkp\Core\Oai\OaiNames;
use Pkp\Core\Oai\OaiRecord;
use Pkp\Core\Oai\OaiSource;

/** The current version of every preprint. Earlier ones have no record, also if they have DOIs of their own. */
final class PreprintsForHarvesters implements OaiSource
{
    /** Before the number of the submission in an identifier. */
    private const string NAME = 'preprint';

    /** A correction does not change the submission. */
    private const string CHANGED = 'greatest(coalesce(publications.last_modified, submissions.last_modified), coalesce(submissions.last_modified, publications.last_modified))';

    public function names(): OaiNames
    {
        return new OaiNames(self::NAME);
    }

    public function live(Collection $servers, OaiFilter $filter): Builder
    {
        return Publication::query()
            ->select('publications.*')->selectRaw(self::CHANGED.' as changed')
            ->with(['submission.context', 'section'])
            ->join('submissions', 'submissions.current_publication_id', 'publications.publication_id')
            ->join('sections', 'sections.section_id', 'publications.section_id')
            ->where('publications.status', PublicationStatus::Published)
            ->when($filter->identifier, fn (Builder $preprints, OaiIdentifier $wanted) => $wanted->stage === null
                ? $preprints->where('publications.submission_id', $wanted->id)
                : $preprints->whereRaw('1 = 0'));
    }

    /** @param Publication $preprint */
    public function record(Model $preprint): OaiRecord
    {
        return OaiRecord::live(self::identifier($preprint->submission_id), $preprint, $preprint);
    }

    public static function identifier(int $submissionId): OaiIdentifier
    {
        return new OaiIdentifier(self::NAME, $submissionId);
    }
}
