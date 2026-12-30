<?php

namespace Pkp\Core\Http\Requests\Publications;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesVersion;

/** The metadata of a version, for an application that has nothing to add. */
final class UpdatePublicationRequest extends ApiRequest
{
    use WritesVersion;

    public function rules(): array
    {
        return $this->versionRules();
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [$this->checkVersion(...)];
    }

    public function changes(): array
    {
        return $this->versionChanges();
    }
}
