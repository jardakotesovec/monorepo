<?php

namespace Urn\Ojs;

use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Publication;
use Pkp\Galleys\Galley;
use Urn\UrnKind;
use Urn\UrnPlugin as SharedPlugin;

/** Issues, articles and galleys. */
final class UrnPlugin extends SharedPlugin
{
    protected const string SYMBOLS = 'jviYagpx';

    protected const array REASONS = ['issue_missing' => 'plugins.pubIds.urn.editor.missingIssue'];

    protected static function kinds(): array
    {
        return [
            new UrnKind(KindsOfJournals::ISSUE, Issue::class, 'issue', 'Issue', 'issues', '%j.v%vi%i'),
            new UrnKind(IdentifiedKind::WORK, Publication::class, 'article', 'Publication', 'submissions', '%j.v%vi%i.%a'),
            new UrnKind(IdentifiedKind::REPRESENTATION, Galley::class, 'galley', 'Representation', 'representations', '%j.v%vi%i.%a.g%g'),
        ];
    }
}
