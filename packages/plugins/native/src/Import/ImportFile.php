<?php

namespace NativeXml\Import;

use Closure;
use Illuminate\Support\Facades\DB;
use NativeXml\Format;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\ImportExport\Xml\Marker;
use Pkp\Core\ImportExport\Xml\RecordReader;
use Pkp\Core\Localization\Languages;
use Throwable;

/**
 * Reads a file of version 3.3 to 3.6. The older formats have other names for some things, and the readers know both.
 *
 * The file is not checked against a schema, as that would need all of it in
 * memory and says things that only programmers understand. Whatever cannot be
 * used is reported by the reader that comes across it.
 */
abstract class ImportFile extends Import
{
    public function name(): string
    {
        return 'import';
    }

    public function title(): string
    {
        return __('plugins.importexport.native.import');
    }

    public function description(): string
    {
        return __('plugins.importexport.native.import.description');
    }

    public function accepts(): array
    {
        return ['xml'];
    }

    /**
     * @param  list<string>  $roots  names that the outermost element can have
     * @param  list<string>  $containers  names of the elements around works, see RecordReader
     * @param  array<string, list<string>>  $elements  what can be in an element, as in Format::ELEMENTS
     */
    protected function open(Run $run, array $roots, array $containers, array $elements): Session
    {
        $reader = new RecordReader(
            $run->source(),
            Format::NAMESPACE,
            $roots,
            $containers,
            directory: $run->temporaryDirectory(),
            languages: Languages::renamed([...$run->context->submissionLocales(), ...$run->context->submissionMetadataLocales(), ...$run->context->formLocales()]),
        );

        return app(Session::class, ['run' => $run, 'reader' => $reader, 'elements' => $elements]);
    }

    /**
     * What is in the file, one after the other. Nothing at all is an error.
     *
     * @return iterable<Element|Marker>
     */
    protected function parts(Session $session): iterable
    {
        foreach ($session->reader->read() as $part) {
            yield $part;
            $session->run->progress($session->reader->percentRead(), 100);
        }

        if ($session->run->report->kinds() === [] && ! $session->run->report->hasErrors()) {
            throw new RunFailed(__('plugins.importexport.native.import.error.empty'));
        }
    }

    /** An element where there should be a work. */
    protected function skip(Element $part, Session $session): void
    {
        $session->place = __('plugins.importexport.native.line', ['line' => $part->line]);
        $session->warning('plugins.importexport.common.error.unknownElement', ['param' => $part->name]);
        $part->discard();
    }

    /**
     * An error of the application itself is only in the log, but people can see
     * where in the file it happened. It would not make sense to go on.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    protected function attempt(Session $session, Closure $work): mixed
    {
        try {
            return DB::transaction($work);
        } catch (RunFailed $failure) {
            throw $failure;
        } catch (Throwable $exception) {
            report($exception);
            $session->error('manager.importExport.error.unexpected');

            throw new RunFailed;
        }
    }
}
