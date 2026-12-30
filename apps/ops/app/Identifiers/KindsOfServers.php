<?php

namespace App\Identifiers;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/** Preprints, their galleys and their files. */
final class KindsOfServers implements DoiItems, IdentifiedKinds
{
    public function types(): array
    {
        return [IdentifiedKind::WORK => 'publications', IdentifiedKind::REPRESENTATION => 'publications.galleys'];
    }

    public function of(Model $preprint): array
    {
        /** @var Publication $preprint */
        $entries = [new DoiEntry(IdentifiedKind::WORK, $preprint, __('common.publication'), $preprint, $preprint->isPublished(), sameAs: '')];

        foreach ($preprint->loadMissing('galleys')->galleys as $galley) {
            $entries[] = new DoiEntry(IdentifiedKind::REPRESENTATION, $galley, (string) $galley->label, $preprint, $preprint->isPublished(), sameAs: "$galley->locale $galley->label");
        }

        return $entries;
    }

    public function in(Server $server): array
    {
        $preprints = $server->submissions()->getQuery()->select('submissions.submission_id');

        return [
            new IdentifiedKind(IdentifiedKind::WORK, Publication::query()->whereIn('publications.submission_id', $preprints), 'publication'),
            new IdentifiedKind(IdentifiedKind::REPRESENTATION, Galley::query()->whereHas('publication', fn (Builder $versions) => $versions->whereIn('publications.submission_id', $preprints)), 'galley'),
            new IdentifiedKind(IdentifiedKind::FILE, SubmissionFile::query()->whereIn('submission_files.submission_id', $preprints), 'file'),
        ];
    }

    /** %j initials of the server, %a number of the submission, %b of the version, %g of the galley, %f of the file, and %x the publisher id. */
    public function symbols(Model $item, Server $server): array
    {
        $preprint = IdentifiedKind::versionOf($item);

        return [
            '%j' => Pattern::initials($server),
            '%x' => $item->getAttribute('publisher_id'),
            '%a' => $item instanceof SubmissionFile ? $item->submission_id : $preprint?->submission_id,
            '%b' => $preprint?->id,
            '%g' => $item instanceof Galley ? $item->id : null,
            '%f' => $item instanceof SubmissionFile ? $item->id : null,
        ];
    }

    /** Where a DOI of the item leads to, for plugins that register it. */
    public static function address(Model $item): string
    {
        /** @var Publication $preprint */
        $preprint = IdentifiedKind::versionOf($item);

        return $preprint->addressForDoi().($item instanceof Galley ? "/{$item->urlId()}" : '');
    }
}
