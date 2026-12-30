<?php

namespace Pkp\Core\Actions\Contexts;

use Illuminate\Filesystem\FilesystemManager;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Events\ContextCreated;
use Pkp\Core\Installation\ContextDefaults;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;

/** Creates a context that is ready for work: with roles, a section, menus, texts and all the other defaults. */
final readonly class CreateContext
{
    public function __construct(
        private ContextDefaults $defaults,
        private CurrentContext $current,
        private FilesystemManager $files,
        private ApplicationDefinition $application,
    ) {}

    /** @param array<string, mixed> $attributes at least path, name, contact_name and contact_email */
    public function handle(array $attributes, ?User $actor): Context
    {
        $site = Site::current();
        $primaryLocale = $attributes['primary_locale'] ?? $site->primary_locale;

        return DB::transaction(function () use ($attributes, $actor, $site, $primaryLocale) {
            $context = new Context([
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
                'seq' => Context::query()->max('seq') + 1,
                ...DefaultText::data('context_defaults'),
                ...$attributes,
            ]);
            $context->fill([...$this->defaults->texts($context), ...$attributes])->save();

            $this->current->run($context, function () use ($context, $actor) {
                $this->defaults->create($context);
                $this->makeManager($context, $actor);
                ContextCreated::dispatch($context);
            });

            // A server that does not allow this should say so now, not at the first submission.
            foreach (['local', 'public'] as $disk) {
                $this->files->disk($disk)->makeDirectory($this->application->context()->directory."/$context->id");
            }

            return $context;
        });
    }

    /** The first of the default groups with the role: "Journal manager". */
    private function makeManager(Context $context, ?User $actor): void
    {
        $actor?->memberships()->create([
            'user_group_id' => $context->userGroups()->where('role_id', Role::Manager)->orderBy('user_group_id')->firstOrFail()->id,
            'date_start' => now(),
        ]);
    }
}
