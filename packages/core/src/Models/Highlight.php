<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\OfContextOrSite;

/** A teaser with a link on the home page of a context, or of the site if it has no context. */
final class Highlight extends Model
{
    use HasFactory, HasSettings, OfContextOrSite;

    /** Of the images, below the public directory of the owner. */
    public const string IMAGE_FOLDER = 'highlights';

    protected $primaryKey = 'highlight_id';

    protected function casts(): array
    {
        return ['sequence' => 'integer', 'url' => WebAddress::class];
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

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }
}
