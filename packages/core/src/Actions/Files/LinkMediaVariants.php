<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\VariantGroup;

/**
 * Says that two media files are the same picture for reading online and in high
 * resolution. They have one description, that of the first file.
 */
final readonly class LinkMediaVariants
{
    /** What the variants have in common. The name is not. */
    public const array SHARED = [
        'caption', 'copyright_owner', 'creator', 'creation_date', 'credit', 'description',
        'language', 'publisher', 'source', 'sponsor', 'subject', 'terms',
    ];

    public function __construct(private ActivityLog $log) {}

    /** @param SubmissionFile|null $variant null to separate the file from its variant */
    public function handle(SubmissionFile $file, ?SubmissionFile $variant, ?User $actor): void
    {
        DB::transaction(function () use ($file, $variant, $actor) {
            $changed = collect([$file, $variant ?? $this->variantOf($file)])->filter();

            // The database takes the files out of the group.
            VariantGroup::query()->whereKey(array_filter([$file->variant_group_id, $variant?->variant_group_id]))->delete();
            $file->refresh();

            if ($variant !== null) {
                $group = VariantGroup::create();
                $file->update(['variant_group_id' => $group->id]);

                $shared = array_filter(array_map(fn (string $name) => $file->getAttribute($name), array_combine(self::SHARED, self::SHARED)), filled(...));
                $variant->refresh()->fill([...$shared, 'variant_group_id' => $group->id])->save();
            }

            $changed->each(fn (SubmissionFile $file) => $this->log->recordFile($file, SubmissionLogEvent::FileEdited, $actor));
        });
    }

    private function variantOf(SubmissionFile $file): ?SubmissionFile
    {
        return $file->variant_group_id === null
            ? null
            : $file->submission->files()->where('variant_group_id', $file->variant_group_id)->whereKeyNot($file->id)->first();
    }
}
