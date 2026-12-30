<?php

namespace Pkp\Core\Http\Resources\Submissions;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Extensions\Contracts\SubmissionStep;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Mail\Submissions\SubmissionAcknowledgement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Submissions\AssignedAuthors;
use Pkp\Core\Submissions\WizardSteps;

/**
 * The way to submitting a draft. Which metadata the context asks for is in `requirements` of the publication.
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
        $context = $this->context;
        $authors = AssignedAuthors::of($this->resource)->pluck('email')->all();

        return [
            'submissionId' => $this->id,
            'publicationId' => $this->current_publication_id,
            // Where the author stopped.
            'step' => WizardSteps::reached($this->resource, $this->steps),
            'steps' => array_map(fn (string $name, WizardStep|SubmissionStep $step) => [
                'step' => $name,
                'label' => $step->label(),
                'help' => $step->help($context),
            ], array_keys($this->steps), $this->steps),
            'problems' => array_map(
                fn (array $problem) => ['step' => WizardSteps::with($problem['property'], $this->steps), ...$problem],
                $this->problems->describe(),
            ),
            'canSubmit' => $this->problems->isEmpty(),
            /** @var list<string> Who gets the link to come back, and the confirmation in the end. An editor who submits alone gets none. */
            'savedLinkTo' => $authors ?: [$request->user()->email],
            /** @var list<string> */
            'confirmationTo' => SubmissionAcknowledgement::isEnabledIn($context) ? $authors : [],
            // Has to be agreed to, if there is one.
            'copyrightNotice' => $context->copyright_notice->isEmpty() ? null : $context->copyright_notice,
            ...self::choices($context, $this->sections),
            // Null if authors do not choose them.
            'categories' => $context->submit_with_categories
                ? $context->categories()->orderBy('category_id')->get()->map(fn (Category $category) => [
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
    public static function choices(Context $context, Collection $sections): array
    {
        return [
            /** @var list<string> */
            'locales' => $context->submissionLocales(),
            // Else a submission can also be without one.
            'isSectionRequired' => Section::isRequired(),
            'sections' => $sections->map(fn (Section $section) => [
                'id' => $section->id,
                'title' => $section->name(),
                'policy' => $section->policy,
            ])->values(),
        ];
    }
}
