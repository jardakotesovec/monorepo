<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\OfJournalOrSite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A teaser with a link on the home page of a journal, or of the site if it has no journal. */
final class Highlight extends Model
{
    use HasFactory, HasSettings, OfJournalOrSite;

    /** Of the images, below the public directory of the owner. */
    public const string IMAGE_FOLDER = 'highlights';

    protected $primaryKey = 'highlight_id';

    protected function casts(): array
    {
        return ['sequence' => 'integer'];
    }

    public static function fields(): array
    {
        return [
            Field::inlineHtml('title')->localized()->rules('required'),
            Field::html('description')->localized(),
            Field::string('url_text')->localized()->rules('required')->description('Label of the button with the link.'),
            Field::object('image')->readOnly(),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }
}
