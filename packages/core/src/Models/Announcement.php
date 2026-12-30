<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasNotifications;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\OfContextOrSite;

/** News of a context, or of the site if `assoc_id` is null. */
final class Announcement extends Model
{
    use HasFactory, HasNotifications, HasSettings, OfContextOrSite;

    public const CREATED_AT = 'date_posted';

    public const UPDATED_AT = null;

    public $timestamps = true;

    /** Of the images, below the public directory of the owner. */
    public const string IMAGE_FOLDER = 'announcements';

    protected $primaryKey = 'announcement_id';

    public function __construct(array $attributes = [])
    {
        // The type of contexts. Announcements of the site have it too.
        $this->attributes = ['assoc_type' => ApplicationDefinition::current()->context()->assocType];

        parent::__construct($attributes);
    }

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

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'assoc_id');
    }

    /** @return BelongsTo<AnnouncementType, $this> */
    public function type(): BelongsTo
    {
        return $this->belongsTo(AnnouncementType::class, 'type_id');
    }

    /** Needs the context, if it is of one. */
    public function url(): string
    {
        return url(($this->context->path ?? 'index')."/announcement/view/$this->id");
    }

    public function isActive(): bool
    {
        return $this->date_expire === null || ! $this->date_expire->isBefore(today());
    }
}
