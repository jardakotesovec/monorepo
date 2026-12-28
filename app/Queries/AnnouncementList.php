<?php

namespace App\Queries;

use App\Models\Announcement;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\Concerns\QueriesFields;
use Illuminate\Database\Eloquent\Builder;

/** The announcements of a journal or of the site, the newest first. */
final class AnnouncementList
{
    use QueriesFields;

    /** @return Builder<Announcement> */
    public function of(Journal|Site $owner, ?string $search = null): Builder
    {
        $query = Announcement::query()->ofOwner($owner);

        $this->searchFields($query, ['title', 'descriptionShort', 'description'], $search);

        return $query->orderByDesc('date_posted')->orderByDesc('announcement_id');
    }

    /** @return Builder<Announcement> what is posted and has not expired */
    public function forReaders(Journal|Site $owner): Builder
    {
        return $this->of($owner)->with('type')->active()->where('date_posted', '<=', now());
    }
}
