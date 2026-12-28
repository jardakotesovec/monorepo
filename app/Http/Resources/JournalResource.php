<?php

namespace App\Http\Resources;

use App\Files\WebsiteFiles;
use App\Models\Journal;
use Illuminate\Http\Request;

/** @mixin Journal */
final class JournalResource extends Resource
{
    protected array $abilities = ['update', 'delete', 'manageSettings'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'isEnabled' => $this->enabled,
            'isBeingDeleted' => $this->is_being_deleted,
            ...$this->fields(['name', 'acronym', 'abbreviation', 'description', 'country', 'contact_name', 'contact_email']),
            'thumbnail' => (object) app(WebsiteFiles::class)->describe($this->resource, 'journal_thumbnail'),
            'primaryLocale' => $this->primary_locale,
            'locales' => $this->locales(),
            'formLocales' => $this->formLocales(),
            'submissionLocales' => $this->submissionLocales(),
            'submissionMetadataLocales' => $this->submissionMetadataLocales(),
            'defaultSubmissionLocale' => $this->defaultSubmissionLocale(),
            ...$this->can(),
        ];
    }
}
