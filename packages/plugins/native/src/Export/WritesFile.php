<?php

namespace NativeXml\Export;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Xml\XmlBuilder;

/** What all exports have in common. */
trait WritesFile
{
    /**
     * Without embedding, the file names the files of the submissions by their
     * place below the folder for files. Whoever moves a context on a server can
     * copy that folder instead of a file of many gigabytes. In the browser
     * nobody could get at the files.
     *
     * @return list<Field>
     */
    public function options(Context $context, ?User $user): array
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
            contributorRoles: $run->context->contributorRoles()->orderBy('contributor_role_id')->get(),
            identifiers: app(PublicIdentifiers::class),
            context: $run->context,
            reader: $run->inConsole ? null : $run->user,
        );
    }
}
