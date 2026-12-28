<?php

namespace App\Actions\Identifiers;

use App\Enums\IdentifiedKind;
use App\Extensions\Contracts\PublicIdentifier;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Takes an identifier away from many things at once, e.g. because the settings have changed. */
final readonly class ClearIdentifiers
{
    /** From everything in the journal, also from what is published. */
    public function ofJournal(PublicIdentifier $identifier, Journal $journal): void
    {
        DB::transaction(fn () => array_map(fn (IdentifiedKind $kind) => $this->clear($identifier, $kind, $kind->in($journal)), IdentifiedKind::cases()));
    }

    /** From all versions of the articles that are in an issue, and from their galleys. The issue keeps its own. */
    public function ofArticlesIn(PublicIdentifier $identifier, Issue $issue): void
    {
        $submissions = Publication::query()->where('issue_id', $issue->id)->select('submission_id');

        DB::transaction(function () use ($identifier, $submissions) {
            $this->clear($identifier, IdentifiedKind::Publication, Publication::query()->whereIn('publications.submission_id', $submissions));
            $this->clear($identifier, IdentifiedKind::Galley, Galley::query()
                ->whereHas('publication', fn (Builder $publications) => $publications->whereIn('publications.submission_id', $submissions)));
        });
    }

    /** @param Builder<Publication>|Builder<Galley>|Builder<SubmissionFile>|Builder<Issue> $items */
    private function clear(PublicIdentifier $identifier, IdentifiedKind $kind, Builder $items): void
    {
        $field = $kind->itemClass()::field($identifier->name());

        if ($field !== null) {
            $model = $items->getModel();

            DB::table($model->getSettingsTable())
                ->where('setting_name', $field->storageName)
                ->whereIn($model->getKeyName(), $items->select($model->qualifyColumn($model->getKeyName()))->toBase())
                ->delete();
        }
    }
}
