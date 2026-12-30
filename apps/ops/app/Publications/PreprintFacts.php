<?php

namespace App\Publications;

use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkDescription;
use Pkp\Core\Publications\WorkFacts;

/** A preprint is on its server. */
final class PreprintFacts implements WorkFacts
{
    public function of(Publication $preprint): WorkDescription
    {
        return new WorkDescription(container: (string) $preprint->submission->context->name, pages: $preprint->pages ?: null);
    }

    public function orcidType(): string
    {
        return 'preprint';
    }

    public function relations(): array
    {
        return ['submission.context'];
    }
}
