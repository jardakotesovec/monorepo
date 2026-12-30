<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\Files\FileName;
use Pkp\Core\ImportExport\Report;

/**
 * One import or export of a tool, see ImportExportTool. Only the person who
 * started it sees it: the file can have more in it than others may know.
 */
final class ToolRun extends Model
{
    use HasFactory, Prunable;

    public const CREATED_AT = 'date_created';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $primaryKey = 'tool_run_id';

    protected $attributes = ['status' => ToolRunStatus::Waiting->value, 'input' => '{}', 'starts' => 0];

    protected static function booted(): void
    {
        self::deleted(fn (self $run) => Storage::disk('local')->deleteDirectory($run->directory()));
    }

    protected function casts(): array
    {
        return [
            'status' => ToolRunStatus::class,
            'input' => 'array',
            'report' => 'array',
            'starts' => 'integer',
            'date_created' => 'datetime',
            'date_started' => 'datetime',
            'date_finished' => 'datetime',
        ];
    }

    /**
     * Files that nobody needs any more. They can have personal data.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('date_created', '<', now()->subWeek());
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** What came in or went out, and what went wrong. */
    public function outcome(): Report
    {
        return Report::fromArray($this->report ?? []);
    }

    /** Of the messages: the one in which the person worked who started it, in a command that of the context. */
    public function locale(): string
    {
        return $this->input['locale'] ?? $this->user?->preferredLocale() ?? $this->context->primary_locale;
    }

    /** Its files, on the private disk. */
    public function directory(): string
    {
        return ApplicationDefinition::current()->context()->directory."/$this->context_id/tools/$this->id";
    }

    /** The file that was sent. It is deleted when the import is over. */
    public function sourcePath(): string
    {
        return "{$this->directory()}/source";
    }

    /** The file that was written, for Download::send(). */
    public function resultPath(): string
    {
        return "{$this->directory()}/result.".FileName::safeExtension((string) $this->result_name);
    }
}
