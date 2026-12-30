<?php

namespace App\Actions;

use App\Enums\FormatEvent;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** With its files. */
final readonly class DeletePublicationFormat
{
    public function __construct(private DeleteSubmissionFile $deleteFile, private ActivityLog $log) {}

    public function handle(PublicationFormat $format, ?User $actor): void
    {
        DB::transaction(function () use ($format, $actor) {
            $format->files()->get()->each(fn (SubmissionFile $file) => $this->deleteFile->handle($file, $actor));
            $format->delete();
            $this->log->record($format->publication->submission, FormatEvent::FormatRemoved, $actor, ['publication_format_name' => $format->name]);
        });
    }
}
