<?php

namespace App\Actions;

use App\Enums\FormatEvent;
use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Adds or changes a publication format. Its files are added like any other, see AddSubmissionFile. */
final readonly class SavePublicationFormat
{
    private const array CODES = ['isbn13' => IdentificationCode::ISBN_13, 'isbn10' => IdentificationCode::ISBN_10];

    public function __construct(private MarkPublicationChanged $mark, private ActivityLog $log) {}

    /** @param array<string, mixed> $changes by attribute name, and isbn13 and isbn10 */
    public function handle(Publication $publication, PublicationFormat $format, array $changes, ?User $actor): PublicationFormat
    {
        return DB::transaction(function () use ($publication, $format, $changes, $actor) {
            $wasOffered = $format->isOffered();
            $format->patch(Arr::except($changes, array_keys(self::CODES)));
            $format->seq ??= 1 + (float) $publication->publicationFormats()->reorder()->max('seq');

            $format->entry_key ??= $format->physical_format ? PublicationFormat::PRINTED : PublicationFormat::DIGITAL;

            if (isset($changes['is_available'])) {
                $format->is_approved = $format->is_available;
            }

            $format->publication()->associate($publication)->save();

            foreach (array_intersect_key(self::CODES, $changes) as $name => $code) {
                blank($changes[$name])
                    ? $format->identificationCodes()->where('code', $code)->delete()
                    : $format->identificationCodes()->updateOrCreate(['code' => $code], ['value' => $changes[$name]]);
            }

            $this->note($format, $wasOffered, $actor);
            $this->mark->handle($publication, $actor, isMetadata: false);

            return $format;
        });
    }

    /** In the history of the submission. */
    private function note(PublicationFormat $format, bool $wasOffered, ?User $actor): void
    {
        $events = array_filter([
            $format->wasRecentlyCreated ? FormatEvent::FormatCreated : null,
            match ([$wasOffered, $format->isOffered()]) {
                [false, true] => FormatEvent::FormatMadeAvailable,
                [true, false] => FormatEvent::FormatMadeUnavailable,
                default => null,
            },
        ]);

        foreach ($events as $event) {
            $this->log->record($format->publication->submission, $event, $actor, ['publication_format_name' => $format->name]);
        }
    }
}
