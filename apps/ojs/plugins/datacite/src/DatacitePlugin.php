<?php

namespace Datacite;

use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\Plugin;

final class DatacitePlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.datacite.settings.form';

        return [
            Field::string('username')->rules('max:50')->label("$form.username")->description('plugins.importexport.datacite.intro'),
            Field::string('password')->encrypted()->hidden()->rules('max:50')->label('plugins.importexport.common.settings.form.password'),
            Field::boolean('test_mode')->label('plugins.importexport.common.settings.form.testMode.label')->description("$form.testMode.description"),
            Field::string('test_username')->rules('max:50')->label("$form.testUsername")->onlyIf('test_mode', true),
            Field::string('test_password')->encrypted()->hidden()->rules('max:50')->label("$form.testPassword")->onlyIf('test_mode', true),
            Field::string('test_doi_prefix')->storedAs('testDOIPrefix')->rules('max:50', 'regex:/^10\.\d+(\.\d+)*$/D')->label("$form.testDOIPrefix")->onlyIf('test_mode', true),
        ];
    }

    public static function checkSettings(array $settings, ?Journal $journal): array
    {
        return $settings['test_mode'] && blank($settings['test_doi_prefix'])
            ? ['test_doi_prefix' => __('plugins.importexport.datacite.settings.form.testDOIPrefixRequired')]
            : [];
    }

    public function boot(): void
    {
        $this->extend(DoiRegistrationAgency::class, DataciteAgency::class);
    }
}
