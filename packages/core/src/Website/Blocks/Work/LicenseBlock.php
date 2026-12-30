<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\License;

/** What others may do with the article. */
final readonly class LicenseBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.license';
    }

    public function title(): string
    {
        return __('submission.license');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.license';
    }

    public function data(WorkPage $page): ?array
    {
        $publication = $page->publication;
        $holder = (string) $publication->copyright_holder;
        $terms = $page->submission->context->license_terms;

        return blank($publication->license_url) && $terms->isEmpty() ? null : [
            'license' => filled($publication->license_url) ? new License($publication->license_url) : null,
            'copyright' => $holder === '' ? null : __('submission.copyrightStatement', ['copyrightHolder' => $holder, 'copyrightYear' => $publication->copyright_year]),
            'terms' => $terms,
        ];
    }
}
