<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Pkp\Core\Enums\LibraryFileType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** A form, contract or the like that editors share, for the context or for one submission. */
final class LibraryFile extends Model
{
    use HasFactory, HasSettings;

    public const CREATED_AT = 'date_uploaded';

    public const UPDATED_AT = 'date_modified';

    public $timestamps = true;

    protected $primaryKey = 'file_id';

    protected function casts(): array
    {
        return [
            'type' => LibraryFileType::class,
            'file_size' => 'integer',
            'public_access' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
            Field::string('description')->localized(),
        ];
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** On the private disk. */
    public function path(): string
    {
        return "contexts/{$this->context_id}/library/{$this->file_name}";
    }

    /** The name under which people get the file: "Agreement-PER.pdf" */
    public function downloadName(): string
    {
        $extension = pathinfo($this->original_file_name, PATHINFO_EXTENSION);
        $base = $extension === '' ? $this->original_file_name : Str::beforeLast($this->original_file_name, ".$extension");

        return "$base-{$this->type->suffix()}".($extension === '' ? '' : ".$extension");
    }
}
