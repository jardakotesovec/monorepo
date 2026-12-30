<?php

namespace App\Actions\Publications;

use App\Publications\BodyText;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use stdClass;

/** Keeps the text of the editor in one language. The other languages stay. Readers see nothing of it before SaveEditorGalley. */
final readonly class SaveBodyText
{
    public function __construct(private BodyText $bodyText, private StoredFiles $stored) {}

    public function handle(Publication $publication, string $locale, stdClass $document, ?string $citationStyle, User $actor): void
    {
        DB::transaction(function () use ($publication, $locale, $document, $citationStyle, $actor) {
            // Two people can save two languages at the same time.
            Publication::lockRow($publication->id);
            $saved = $this->bodyText->read($publication);
            $content = json_encode([
                'doc' => [...$saved['documents'], $locale => $document],
                'citationStyle' => $citationStyle ?? $saved['citationStyle'],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $stored = $this->stored->write($content, 'json', 'application/json', $publication->submission);
            $file = BodyText::fileOf($publication);

            if ($file === null) {
                // Not by CreateSubmissionFile: nobody uploaded something that the others should hear of.
                $publication->files()->make(['submission_id' => $publication->submission_id, 'file_stage' => FileStage::BodyText, 'name' => [$publication->submission->locale => 'bodyText.json']])
                    ->fill(['file_id' => $stored->id, 'uploader_user_id' => $actor->id])->save();

                return;
            }

            // Somebody who writes saves often. Only the last one is kept.
            $old = $file->file_id;
            $file->update(['file_id' => $stored->id, 'uploader_user_id' => $actor->id]);
            $file->revisions()->where('file_id', $old)->delete();
            $this->stored->deleteUnused([$old]);
        });
    }
}
