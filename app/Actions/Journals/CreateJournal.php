<?php

namespace App\Actions\Journals;

use App\Enums\Role;
use App\Events\JournalCreated;
use App\Installation\JournalDefaults;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Support\CurrentJournal;
use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;

/** Creates a journal that is ready for work: with roles, a section, menus, texts and all the other defaults. */
final readonly class CreateJournal
{
    public function __construct(
        private JournalDefaults $defaults,
        private CurrentJournal $current,
        private FilesystemManager $files,
    ) {}

    /** @param array<string, mixed> $attributes at least path, name, contact_name and contact_email */
    public function handle(array $attributes, ?User $actor): Journal
    {
        $site = Site::current();
        $primaryLocale = $attributes['primary_locale'] ?? $site->primary_locale;

        return DB::transaction(function () use ($attributes, $actor, $site, $primaryLocale) {
            $journal = new Journal([
                'primary_locale' => $primaryLocale,
                'supported_locales' => $site->locales(),
                'supported_form_locales' => [$primaryLocale],
                'supported_added_submission_locales' => [$primaryLocale],
                'supported_submission_locales' => [$primaryLocale],
                'supported_submission_metadata_locales' => [$primaryLocale],
                'supported_default_submission_locale' => $primaryLocale,
                'enabled' => true,
                'enable_geo_usage_stats' => 'disabled',
                'enable_institution_usage_stats' => false,
                'seq' => Journal::query()->max('seq') + 1,
                ...$attributes,
            ]);
            $journal->fill([...$this->defaults->texts($journal), ...$attributes])->save();

            $this->current->run($journal, function () use ($journal, $actor) {
                $this->defaults->create($journal);
                $this->makeManager($journal, $actor);
                JournalCreated::dispatch($journal);
            });

            // A server that does not allow this should say so now, not at the first submission.
            foreach (['local', 'public'] as $disk) {
                $this->files->disk($disk)->makeDirectory("journals/$journal->id");
            }

            return $journal;
        });
    }

    /** The first of the default groups with the role: "Journal manager". */
    private function makeManager(Journal $journal, ?User $actor): void
    {
        $actor?->memberships()->create([
            'user_group_id' => $journal->userGroups()->where('role_id', Role::Manager)->orderBy('user_group_id')->firstOrFail()->id,
            'date_start' => now(),
        ]);
    }
}
