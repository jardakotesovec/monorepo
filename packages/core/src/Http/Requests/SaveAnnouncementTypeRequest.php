<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Models\AnnouncementType;

final class SaveAnnouncementTypeRequest extends ApiRequest
{
    public function rules(): array
    {
        return $this->fieldRules(AnnouncementType::class);
    }
}
