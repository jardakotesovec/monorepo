<?php

namespace App\Http\Requests;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesVersion;

/** The metadata of a version, its place in the series and the licence of its chapters, which authors do not choose. */
final class UpdateBookRequest extends ApiRequest
{
    use WritesVersion;

    public function rules(): array
    {
        return [
            ...$this->versionRules(),
            ...$this->isManager() ? [
                'chapterLicenseUrl' => ['nullable', 'string', 'url:http,https', 'max:2047'],
                'seriesPosition' => ['nullable', 'string', 'max:255'],
            ] : [],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [$this->checkVersion(...), $this->checkDate(...)];
    }

    public function changes(): array
    {
        return $this->versionChanges();
    }
}
