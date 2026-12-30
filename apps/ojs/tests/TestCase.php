<?php

namespace Tests;

use App\Publications\ContentsOfVersion;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\TestCase as CoreTestCase;

abstract class TestCase extends CoreTestCase
{
    /** A version made from another one, of the same kind. */
    protected function newVersion(Publication $source, bool $isMinor, ?User $actor): Publication
    {
        return app(CreateVersion::class)->handle($source, null, $isMinor, $actor, copy: app(ContentsOfVersion::class)->copy(...));
    }
}
