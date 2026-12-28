<?php

namespace App\Http\Requests;

use App\Models\AnnouncementType;

final class SaveAnnouncementTypeRequest extends ApiRequest
{
    public function rules(): array
    {
        return $this->fieldRules(AnnouncementType::class);
    }
}
