<?php

namespace Tests\Feature\Access;

use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\ChecksRouteAccess;
use Pkp\Core\Testing\TestCase;

/** Who opens which address of the API. All of them are listed in ChecksRouteAccess, a server has none of its own. */
final class RouteAccessTest extends TestCase
{
    use ChecksRouteAccess;

    private static function ofThisApplication(): array
    {
        return [
            'management' => [
                'identifiers' => 'show',
            ],
            'missing' => [
                // No plugin gives a preprint another identifier than the DOI.
                'identifiers' => 'assign clear show',
            ],
        ];
    }

    /** Nobody reviews preprints. */
    private function leftOut(): array
    {
        return ['me.reviewAssignment*', 'reviewForms.*', 'reviewerRecommendations.*'];
    }

    private function settings(): array
    {
        return ['enabled_doi_types' => ['publication']];
    }

    private function thingsOf(Server $server, Submission $preprint, User $stranger): array
    {
        return [
            'doiItem' => $preprint->current_publication_id,
            'doiType' => IdentifiedKind::WORK,
            'identifiedItem' => $preprint->current_publication_id,
            'identifiedKind' => IdentifiedKind::WORK,
            'operation' => 'preprints',
        ];
    }
}
