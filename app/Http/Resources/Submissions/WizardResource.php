<?php

namespace App\Http\Resources\Submissions;

use App\Enums\WizardStep;
use App\Extensions\Contracts\SubmissionStep;
use App\Http\Resources\Resource;
use App\Mail\Submissions\SubmissionAcknowledgement;
use App\Models\Category;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Publications\ProblemList;
use App\Submissions\AssignedAuthors;
use App\Submissions\WizardSteps;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The way to submitting a draft. Which metadata the journal asks for is in `requirements` of the publication.
 *
 * @mixin Submission
 */
final class WizardResource extends Resource
{
    /**
     * @param  non-empty-array<string, WizardStep|SubmissionStep>  $steps
     * @param  Collection<int, Section>  $sections  that the author can choose
     */
    public function __construct(
        Submission $submission,
        private readonly array $steps,
        private readonly ProblemList $problems,
        private readonly Collection $sections,
    ) {
        parent::__construct($submission);
    }

    public function toArray(Request $request): array
    {
        $journal = $this->journal;
        $authors = AssignedAuthors::of($this->resource)->pluck('email')->all();

        return [
            'submissionId' => $this->id,
            'publicationId' => $this->current_publication_id,
            // Where the author stopped.
            'step' => WizardSteps::reached($this->resource, $this->steps),
            'steps' => array_map(fn (string $name, WizardStep|SubmissionStep $step) => [
                'step' => $name,
                'label' => $step->label(),
                'help' => $step->help($journal),
            ], array_keys($this->steps), $this->steps),
            'problems' => array_map(
                fn (array $problem) => ['step' => WizardSteps::with($problem['property'], $this->steps), ...$problem],
                $this->problems->describe(),
            ),
            'canSubmit' => $this->problems->isEmpty(),
            /** @var list<string> Who gets the link to come back, and the confirmation in the end. An editor who submits alone gets none. */
            'savedLinkTo' => $authors ?: [$request->user()->email],
            /** @var list<string> */
            'confirmationTo' => SubmissionAcknowledgement::isEnabledIn($journal) ? $authors : [],
            // Has to be agreed to, if there is one.
            'copyrightNotice' => $journal->copyright_notice->isEmpty() ? null : $journal->copyright_notice,
            ...self::choices($journal, $this->sections),
            // Null if authors do not choose them.
            'categories' => $journal->submit_with_categories
                ? $journal->categories()->orderBy('category_id')->get()->map(fn (Category $category) => [
                    'id' => $category->id,
                    'parentId' => $category->parent_id,
                    'title' => $category->title,
                ])
                : null,
        ];
    }

    /**
     * @param  Collection<int, Section>  $sections
     * @return array<string, mixed> what is chosen at the start, and can be changed until the end
     */
    public static function choices(Journal $journal, Collection $sections): array
    {
        return [
            /** @var list<string> */
            'locales' => $journal->submissionLocales(),
            'sections' => $sections->map(fn (Section $section) => [
                'id' => $section->id,
                'title' => $section->title,
                'policy' => $section->policy,
            ])->values(),
        ];
    }
}
