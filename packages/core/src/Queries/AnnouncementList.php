<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\Concerns\QueriesFields;

/** The announcements of a context or of the site, the newest first. */
final class AnnouncementList
{
    use QueriesFields;

    /** @return Builder<Announcement> */
    public function of(Context|Site $owner, ?string $search = null): Builder
    {
        $query = Announcement::query()->ofOwner($owner);

        $this->searchFields($query, ['title', 'descriptionShort', 'description'], $search);

        return $query->orderByDesc('date_posted')->orderByDesc('announcement_id');
    }

    /** @return Builder<Announcement> what is posted and has not expired */
    public function forReaders(Context|Site $owner): Builder
    {
        return $this->of($owner)->with('type')->active()->where('date_posted', '<=', now());
    }
}
