<?php

namespace App\Http\Requests;

use App\Enums\RelationStatus;
use Pkp\Core\Fields\Field;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesVersion;
use Pkp\Core\Models\Publication;

/** The metadata of a version. Authors choose the licence, which elsewhere is for the editorial team. */
final class UpdatePreprintRequest extends ApiRequest
{
    use WritesVersion;

    public function rules(): array
    {
        return [
            ...$this->versionRules(),
            // Without the fields of plugins, which versionRules() has with the languages of the version.
            ...$this->fieldRules(Publication::class, only: fn (Field $field) => $field->name === 'license_url'),
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [$this->checkVersion(...), $this->checkDate(...)];
    }

    public function changes(): array
    {
        $changes = $this->versionChanges();

        if (array_key_exists('relation_status', $changes)) {
            $changes['relation_status'] = $this->enumCase(RelationStatus::class, $changes['relation_status']);

            if ($changes['relation_status'] !== RelationStatus::Published) {
                $changes['vor_doi'] = null;
            }
        }

        return $changes;
    }
}
