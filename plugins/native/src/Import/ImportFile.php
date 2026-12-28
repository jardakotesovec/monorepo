<?php

namespace NativeXml\Import;

use App\ImportExport\Import;
use App\ImportExport\Run;
use App\ImportExport\RunFailed;
use App\ImportExport\Xml\Marker;
use App\ImportExport\Xml\RecordReader;
use App\Localization\Languages;
use Closure;
use Illuminate\Support\Facades\DB;
use NativeXml\Format;
use NativeXml\PluginFields;
use Throwable;

/**
 * Reads a file with articles or issues, of OJS 3.3 to 3.6. The older formats
 * have other names for some things, and the readers know both.
 *
 * The file is not checked against a schema, as that would need all of it in
 * memory and says things that only programmers understand. Whatever cannot be
 * used is reported by the reader that comes across it.
 */
final class ImportFile extends Import
{
    public function __construct(private readonly IssueReader $issues, private readonly Articles $articles) {}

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

    public function run(Run $run): void
    {
        $reader = new RecordReader(
            $run->source(),
            Format::NAMESPACE,
            roots: ['issues', 'issue', 'articles', 'article'],
            containers: ['issues', 'issue', 'articles'],
            directory: $run->temporaryDirectory(),
            languages: Languages::renamed([...$run->journal->submissionLocales(), ...$run->journal->submissionMetadataLocales(), ...$run->journal->formLocales()]),
        );
        $session = new Session($run, $reader, app(Identifiers::class), app(PluginFields::class));

        // What comes before the articles of an issue, read so far. Then the issue itself.
        $head = null;
        $issue = null;

        foreach ($reader->read() as $part) {
            if ($part instanceof Marker) {
                if ($part->begins('issue')) {
                    [$head, $issue] = [$part->element, null];
                } elseif ($head !== null && ($part->begins('articles') || $part->ends('issue'))) {
                    $issue = $this->attempt($session, fn () => $this->issues->take($head, $session));
                    $head->discard();
                    $head = null;
                }

                $issue = $part->ends('issue') ? null : $issue;
            } elseif ($part->name === 'article') {
                $this->attempt($session, fn () => $this->articles->take($part, $issue, $session));
                $part->discard();
            } elseif ($head !== null) {
                $head->children[] = $part;
            } else {
                $session->place = __('plugins.importexport.native.line', ['line' => $part->line]);
                $session->warning('plugins.importexport.common.error.unknownElement', ['param' => $part->name]);
                $part->discard();
            }

            $run->progress($reader->percentRead(), 100);
        }

        if ($run->report->kinds() === [] && ! $run->report->hasErrors()) {
            throw new RunFailed(__('plugins.importexport.native.import.error.empty'));
        }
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
    private function attempt(Session $session, Closure $work): mixed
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
