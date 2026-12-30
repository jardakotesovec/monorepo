<?php

namespace PubMed;

use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\Plugin;

/** Files for PubMed, which publishers upload at the National Library of Medicine. */
final class PubMedPlugin extends Plugin
{
    public static function settings(): array
    {
        $form = 'plugins.importexport.pubmed.settings.form';

        return [Field::string('nlm_title')->rules('max:255')->label("$form.nlmTitle")->description("$form.nlmTitle.description")];
    }

    public function boot(): void
    {
        $this->extend(ImportExportTool::class, PubMedTool::class);
    }
}
