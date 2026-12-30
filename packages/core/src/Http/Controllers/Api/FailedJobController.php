<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Http\Resources\FailedJobDetailsResource;
use Pkp\Core\Http\Resources\FailedJobResource;
use Pkp\Core\Models\FailedJob;
use Pkp\Core\Support\ErrorSummary;
use Throwable;

/** Work in the background that did not succeed, to try it again or to give it up. */
final readonly class FailedJobController
{
    public function __construct(private Kernel $console) {}

    /** The latest first. */
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        return FailedJobResource::collection(FailedJob::query()->orderByDesc('id')->paginate($request->perPage()));
    }

    public function show(FailedJob $failedJob): FailedJobDetailsResource
    {
        return new FailedJobDetailsResource($failedJob);
    }

    /** Put the job into the queue again. */
    public function retry(FailedJob $failedJob): Response
    {
        $this->putBack($failedJob);

        return response()->noContent();
    }

    /** Put all into the queue again. Those for which that is not possible stay on the list. */
    public function retryAll(): JsonResponse
    {
        $retried = $refused = 0;

        foreach (FailedJob::query()->lazyById(200) as $job) {
            try {
                $this->putBack($job);
                $retried++;
            } catch (StateConflict) {
                $refused++;
            }
        }

        return response()->json(['data' => ['retried' => $retried, 'refused' => $refused]]);
    }

    public function destroy(FailedJob $failedJob): Response
    {
        $failedJob->delete();

        return response()->noContent();
    }

    public function destroyAll(): Response
    {
        FailedJob::query()->toBase()->delete();

        return response()->noContent();
    }

    private function putBack(FailedJob $job): void
    {
        if ($obstacle = $job->obstacle()) {
            throw new StateConflict('job_cannot_run', $obstacle);
        }

        try {
            $this->console->call('queue:retry', ['id' => [$job->id]]);
        } catch (Throwable $exception) {
            report($exception);

            throw new StateConflict('job_cannot_run', __('admin.jobs.failed.notRequeued', ['error' => ErrorSummary::of($exception)]));
        }
    }
}
