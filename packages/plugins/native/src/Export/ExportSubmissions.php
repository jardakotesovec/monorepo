<?php

namespace NativeXml\Export;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Submission;

class ExportSubmissions extends Export
{
    use WritesFile;

    /** @param string $name also that of the outermost element */
    public function __construct(private readonly string $name, private readonly WorkWriter $works) {}

    public function name(): string
    {
        return $this->name;
    }

    public function title(): string
    {
        return __('plugins.importexport.native.exportSubmissions');
    }

    public function selects(): Selection
    {
        return CommonSelection::Submissions;
    }

    public function run(Run $run): void
    {
        $writer = $this->openFile($run);
        /** @var Builder<Submission> $submissions */
        $submissions = $run->selection()->reorder();
        $total = $submissions->count();
        $writer->openRoot($this->name);

        $submissions->with($this->works->relations())->lazyById(10, 'submission_id')
            ->each(function (Submission $submission, int $done) use ($run, $writer, $total) {
                $this->works->write($writer, $submission->setRelation('context', $run->context));
                $run->progress($done + 1, $total);
            });

        $writer->xml->close()->finish();
    }
}
