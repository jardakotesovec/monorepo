<?php

namespace Crossref;

use Crossref\Jobs\MatchReferences;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\References\Identifiers;

/** The account, and the DOIs that Crossref finds for references. What is registered says the application. */
abstract class CrossrefPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.crossref.settings.form';

        return [
            Field::string('depositor_name')->rules('required', 'max:60')
                ->label("$form.depositorName")->description("$form.depositorName.description"),
            Field::string('depositor_email')->rules('required', 'email', 'max:90')
                ->label("$form.depositorEmail")->description("$form.depositorEmail.description"),
            Field::string('username')->rules('max:120')
                ->label("$form.username")->description('plugins.importexport.crossref.registrationIntro'),
            Field::string('password')->encrypted()->hidden()->rules('max:50')
                ->label('plugins.importexport.common.settings.form.password'),
            Field::boolean('test_mode')
                ->label('plugins.importexport.common.settings.form.testMode.label')->description("$form.testMode.description"),
        ];
    }

    public function boot(): void
    {
        $this->addFields(Submission::class, Field::boolean(MatchReferences::FIELD)->storedAs('crossref::checkCitationsDOIs')->default(false)->readOnly()->hidden());
        $this->fill('work.reference', 'crossref::reference', $this->reference(...));
        $this->repeat('references', 'hourly', fn (Context $context) => MatchReferences::dispatchIf(Account::of($context)->canAsk(), $context->id));
    }

    /**
     * The DOI of a reference, if it is not in its text anyway.
     *
     * @return array<string, mixed>|null
     */
    private function reference(Citation $citation): ?array
    {
        return filled($citation->doi) && $this->app->make(Identifiers::class)->in($citation->raw_citation)['doi'] === null
            ? ['doi' => $citation->doi]
            : null;
    }
}
