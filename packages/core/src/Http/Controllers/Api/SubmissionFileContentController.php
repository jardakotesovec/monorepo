<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\Download;
use Pkp\Core\Files\ZipDownload;
use Pkp\Core\Http\Requests\ListSubmissionFilesRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Queries\SubmissionFileQuery;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** To download the files of a submission, one or many. */
final class SubmissionFileContentController
{
    /** Download the file. With `inline=1` PDF, images, sound and video are shown in the browser. */
    public function show(Request $request, Context $context, Submission $submission, SubmissionFile $file, Download $download): StreamedResponse
    {
        return $download->send(
            $file->file->path,
            $request->user()->fileRulesFor($submission)->nameFor($file),
            $file->file->mimetype,
            $request->boolean('inline'),
        );
    }

    /** Download the files of a list as a ZIP archive. Takes the same filters as the list. */
    public function archive(ListSubmissionFilesRequest $request, Context $context, Submission $submission, SubmissionFileQuery $files, ZipDownload $zip): BinaryFileResponse
    {
        $rules = $request->user()->fileRulesFor($submission);
        $title = match ($request->stages()) {
            [FileStage::Submission] => __('submission.submit.submissionFiles'),
            [FileStage::ProductionReady] => __('editor.submission.production.productionReadyFiles'),
            default => __('submission.files'),
        };

        return $zip->send(
            $files->get($submission, $request->user(), $request)->map(fn (SubmissionFile $file) => [
                'path' => $file->file->path,
                'name' => $rules->nameFor($file),
            ]),
            $submission->id.'-'.(Str::slug($title) ?: 'files').'.zip',
        );
    }
}
