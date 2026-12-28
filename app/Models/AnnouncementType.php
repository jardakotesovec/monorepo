<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\OfJournalOrSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A group of announcements, e.g. "Call for papers". Types of the site have no journal. */
final class AnnouncementType extends Model
{
    use HasFactory, HasSettings, OfJournalOrSite;

    protected $primaryKey = 'type_id';

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return HasMany<Announcement, $this> */
    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'type_id');
    }
}
