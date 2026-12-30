<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\OfContextOrSite;

/** A group of announcements, e.g. "Call for papers". Types of the site have no context. */
final class AnnouncementType extends Model
{
    use HasFactory, HasSettings, OfContextOrSite;

    protected $primaryKey = 'type_id';

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
        ];
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<Announcement, $this> */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'type_id');
    }
}
