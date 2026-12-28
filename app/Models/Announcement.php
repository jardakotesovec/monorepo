<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasNotifications;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\OfJournalOrSite;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** News of a journal, or of the site if `assoc_id` is null. */
final class Announcement extends Model
{
    use HasFactory, HasNotifications, HasSettings, OfJournalOrSite;

    public const CREATED_AT = 'date_posted';

    public const UPDATED_AT = null;

    public $timestamps = true;

    /** Of the images, below the public directory of the owner. */
    public const string IMAGE_FOLDER = 'announcements';

    protected $primaryKey = 'announcement_id';

    /** The type of journals. Announcements of the site have it too. */
    protected $attributes = ['assoc_type' => 0x100];

    protected function casts(): array
    {
        return [
            'assoc_type' => 'integer',
            'date_expire' => 'date',
            'date_posted' => 'datetime',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required'),
            Field::html('description_short')->localized()->description('Shown in lists of announcements.'),
            Field::html('description')->localized(),
            Field::object('image')->readOnly(),
        ];
    }

    /** What readers see: everything up to and including the day of expiry. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereNull('date_expire')
            ->orWhere('date_expire', '>=', today()));
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'assoc_id');
    }

    /** @return BelongsTo<AnnouncementType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(AnnouncementType::class, 'type_id');
    }

    /** Needs the journal, if it is of one. */
    public function url(): string
    {
        return url(($this->journal->path ?? 'index')."/announcement/view/$this->id");
    }

    public function isActive(): bool
    {
        return $this->date_expire === null || ! $this->date_expire->isBefore(today());
    }
}
