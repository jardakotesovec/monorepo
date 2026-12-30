<?php

namespace Doaj;

use Doaj\Jobs\Synchronize;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\PublicationVersionCreated;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Plugins\Plugin;

/** The Directory of Open Access Journals learns of articles from a file, or from its API. */
final class DoajPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.doaj.settings.form';

        return [
            Field::string('api_key')->encrypted()->hidden()->rules('max:100')
                ->label("$form.apiKey")->description('plugins.importexport.doaj.registrationIntro'),
            Field::boolean('automatic_registration')->default(false)
                ->label("$form.automaticRegistration.description"),
        ];
    }

    public function boot(): void
    {
        // With a DOI for each version they are in the version, otherwise in the submission.
        foreach ([Submission::class, Publication::class] as $model) {
            $this->addFields($model,
                Field::enum('doaj_status', Status::class)->storedAs('doaj::status')->default(Status::NotDeposited)->readOnly()->hidden(),
                Field::string('doaj_message')->storedAs('doaj_failedMsg')->readOnly()->hidden(),
                Field::integer('doaj_failures')->storedAs('doaj::failures')->default(0)->readOnly()->hidden(),
                // Of the record at DOAJ, and what is in it.
                Field::string('doaj_id')->storedAs('doaj::id')->readOnly()->hidden(),
                Field::string('doaj_doi')->storedAs('doaj::doi')->readOnly()->hidden(),
                Field::string('doaj_url')->storedAs('doaj::url')->readOnly()->hidden(),
            );
        }

        $this->extend(ImportExportTool::class, DoajTool::class);
        $follow = $this->app->make(FollowVersions::class);
        $this->listen(PublicationVersionCreated::class, $follow->created(...));
        $this->listen(PublicationPublished::class, $follow->changed(...));
        $this->listen(PublicationChanged::class, $follow->changed(...));
        $this->listen(PublicationUnpublished::class, $follow->unpublished(...));
        $this->repeat('registration', 'daily', fn (Journal $journal) => Synchronize::dispatchIf(DoajClient::canAsk($journal), $journal->id, $this->setting('automatic_registration', $journal)));
    }
}
