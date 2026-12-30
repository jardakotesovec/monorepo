<?php

namespace Pkp\Core\Testing;

use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Tries every address of the API below a submission. The test says what each of its people can do there. The routes that name
 * no submission are in ChecksRouteAccess.
 *
 * @property Submission $submission
 */
trait ChecksSubmissionAccess
{
    /** @var array<string, list<int|string>> what can be in the place of a parameter: what the submission has, and words such as the type of a decision */
    private array $ids;

    /** Makes the requests of this person from now on. */
    abstract protected function as(User $user): static;

    /**
     * Everything else gets at least as far as the check of what was sent.
     *
     * @param  list<string>  $routes
     */
    private function assertCannot(array $routes, User $user, string ...$methods): void
    {
        $this->assertEqualsCanonicalizing($routes, array_values(array_diff(array_map($this->nameOf(...), $this->routesWith($methods)), $this->as($user)->try($methods))), "What {$user->name()} cannot do");
    }

    /** @param list<string> $routes */
    private function assertCanOnly(array $routes, User $user, string ...$methods): void
    {
        $this->assertEqualsCanonicalizing($routes, $this->as($user)->try($methods), "What {$user->name()} can do");
    }

    /**
     * What the submission has is not there under the address of something else: another context, submission or version.
     *
     * @param  array<string, int|string>  $elsewhere  by the names of parameters, as in $ids
     */
    private function assertNothingIsAt(array $elsewhere, User $user): void
    {
        $own = $this->ids;
        $this->ids = [...$own, ...array_map(Arr::wrap(...), $elsewhere)];
        $routes = array_map($this->nameOf(...), array_filter(
            $this->routesWith(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']),
            fn (Route $route) => array_diff(array_keys($elsewhere), $route->parameterNames()) === []
                // The others name only what is elsewhere, and words.
                && (isset($elsewhere['context']) || array_any(
                    array_diff($route->parameterNames(), array_keys($elsewhere)),
                    fn (string $name) => is_int($own[$name][0] ?? null),
                )),
        ));

        try {
            $this->assertNotEmpty($routes);
            $this->assertSame([], array_values(array_intersect($this->as($user)->try(['GET', 'POST', 'PUT', 'PATCH', 'DELETE']), $routes)));
        } finally {
            $this->ids = $own;
        }
    }

    /**
     * One of what every submission can have, for $ids. An editor makes it.
     *
     * @return array<string, list<int|string>>
     */
    private function partsOf(Submission $submission, User $editor): array
    {
        $create = fn (string $class, array $owner) => $class::factory()->create($owner)->getKey();
        $ofSubmission = ['submission_id' => $submission->id];
        $ofVersion = ['publication_id' => $submission->current_publication_id];
        $log = ['assoc_type' => $submission->getMorphClass(), 'assoc_id' => $submission->id];
        $file = $submission->files()->firstOrFail();
        $libraryFile = LibraryFile::factory()->create([...$ofSubmission, 'context_id' => $submission->context_id]);
        Storage::put($libraryFile->path(), 'Text about moss');
        $task = EditorialTask::factory()->withParticipant($editor)->create([...$log, 'stage_id' => $submission->stage_id, 'created_by' => $editor->id]);

        return [
            'publication' => [$submission->current_publication_id],
            'contributor' => [$create(Contributor::class, $ofVersion)],
            'citation' => [$create(Citation::class, $ofVersion)],
            'dataCitation' => [$create(DataCitation::class, $ofVersion)],
            'funder' => [$create(Funder::class, $ofSubmission)],
            'libraryFile' => [$libraryFile->id],
            'file' => [$file->id],
            'revision' => [$file->revisions()->value('revision_id')],
            'stageAssignment' => $submission->stageAssignments()->pluck('stage_assignment_id')->all(),
            'note' => [$create(Note::class, [...$log, 'user_id' => $editor->id]), $create(Note::class, ['assoc_type' => $file->getMorphClass(), 'assoc_id' => $file->id, 'user_id' => $editor->id])],
            'task' => [$task->getKey()],
            'event' => [$create(EventLogEntry::class, $log)],
            'email' => [$create(EmailLogEntry::class, $log)],
        ];
    }

    /**
     * Makes every request, with one id after the other until one of them works.
     *
     * @param  list<string>  $methods
     * @param  bool  $all  goes on, to see all answers
     * @return list<string> names of the routes that worked
     */
    private function try(array $methods, bool $all = false): array
    {
        $open = [];

        foreach ($this->routesWith($methods) as $route) {
            foreach ($this->addressesOf($route) as $address) {
                DB::beginTransaction();
                $status = $this->json($route->methods()[0], $address)->getStatusCode();
                DB::rollBack();
                $this->assertLessThan(500, $status, "{$route->methods()[0]} $address");
                in_array($status, [401, 403, 404], true) || $open[$this->nameOf($route)] = true;

                if (isset($open[$this->nameOf($route)]) && ! $all) {
                    break;
                }
            }
        }

        return array_keys($open);
    }

    private function nameOf(Route $route): string
    {
        return Str::after($route->getName(), 'api.contexts.submissions.');
    }

    /**
     * @param  list<string>  $methods
     * @return list<Route>
     */
    private function routesWith(array $methods): array
    {
        return collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_contains($route->uri(), '/{context}/submissions/{submission}') && in_array($route->methods()[0], $methods, true))
            ->values()->all();
    }

    /** @return list<string> */
    private function addressesOf(Route $route): array
    {
        $ids = ['context' => [$this->submission->context->path], 'submission' => [$this->submission->id], ...$this->ids];
        $addresses = ["/{$route->uri()}"];

        foreach ($route->parameterNames() as $name) {
            $addresses = collect($addresses)->crossJoin($ids[$name] ?? [1])
                ->map(fn (array $pair) => str_replace('{'.$name.'}', (string) $pair[1], $pair[0]))->all();
        }

        return $addresses;
    }
}
