<?php

namespace NativeXml\Export;

use App\Fields\Field;
use App\Identifiers\PublicIdentifiers;
use App\ImportExport\Run;
use App\Models\Journal;
use App\Models\User;
use App\Xml\XmlBuilder;
use Illuminate\Support\Facades\Storage;

/** What both exports have in common. */
trait WritesFile
{
    /**
     * Without embedding, the file names the files of the submissions by their
     * place below the folder for files. Whoever moves a journal on a server can
     * copy that folder instead of a file of many gigabytes. In the browser
     * nobody could get at the files.
     *
     * @return list<Field>
     */
    public function options(Journal $journal, ?User $user): array
    {
        return $user === null ? [Field::boolean('embed')->default(true)] : [];
    }

    public function extension(): string
    {
        return 'xml';
    }

    private function openFile(Run $run): Writer
    {
        return new Writer(
            XmlBuilder::toFile($run->target()),
            $run->report,
            Storage::disk('local'),
            embeds: ! $run->inConsole || $run->option('embed'),
            contributorRoles: $run->journal->contributorRoles()->orderBy('contributor_role_id')->get(),
            identifiers: app(PublicIdentifiers::class),
            journal: $run->journal,
            reader: $run->inConsole ? null : $run->user,
        );
    }
}
