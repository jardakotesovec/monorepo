<?php

namespace Pkp\Core\OpenApi;

use Dedoc\Scramble\Infer\Configuration\DefinitionMatcher;

/**
 * Scramble reads the code of our own classes, and of those in vendor only the types. The packages are both: links lead to
 * them here, and in a release they are files in vendor.
 */
final class PackageClasses implements DefinitionMatcher
{
    public function matches(string $class): bool
    {
        return str_starts_with($class, 'Pkp\\');
    }
}
