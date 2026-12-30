<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\Concerns\KnowsOwner;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

final class SaveAnnouncementRequest extends ApiRequest
{
    use KnowsOwner, TakesWebsiteFiles;

    protected const array ATTRIBUTES = ['expiryDate' => 'date_expire'];

    public function rules(): array
    {
        $owner = $this->owner();

        return [
            ...$this->fieldRules(Announcement::class),
            'typeId' => ['nullable', 'integer', Rule::exists(AnnouncementType::class, 'type_id')
                ->where('context_id', $owner instanceof Context ? $owner->id : null)],
            'expiryDate' => ['nullable', 'date_format:Y-m-d'],
            ...$this->singleImageRules('image'),
            'notifyReaders' => match (true) {
                // The site has no readers of its own.
                $owner instanceof Site => ['prohibited'],
                // The email would lead to a page that is not there.
                ! $owner->enable_announcements => ['sometimes', 'boolean', 'declined'],
                default => ['boolean'],
            },
        ];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'notify_readers');
    }
}
