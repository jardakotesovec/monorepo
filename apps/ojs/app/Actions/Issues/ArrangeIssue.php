<?php

namespace App\Actions\Issues;

use App\Models\Issue;
use App\Queries\IssueContents;
use App\Queries\IssueSection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Orders the table of contents of an issue and moves articles between its sections. */
final readonly class ArrangeIssue
{
    public function __construct(private IssueContents $contents, private MarkPublicationChanged $changed) {}

    /** @param list<array{sectionId: int, submissionIds: list<int>}> $sections what is not named keeps its section and comes last */
    public function handle(Issue $issue, array $sections, ?User $actor): void
    {
        DB::transaction(function () use ($issue, $sections, $actor) {
            Issue::lockRow($issue->id);

            $articles = $this->contents->of($issue, scheduled: true, with: ['submission'])->flatMap(fn (IssueSection $section) => $section->articles);
            $places = [];

            if (array_diff(array_merge(...array_column($sections, 'submissionIds')), $articles->pluck('submission_id')->all()) !== []) {
                throw StateConflict::listChanged();
            }

            foreach ($sections as ['sectionId' => $sectionId, 'submissionIds' => $submissionIds]) {
                foreach ($submissionIds as $submissionId) {
                    $places[$submissionId] = ['section_id' => $sectionId, 'seq' => count($places)];
                }
            }

            $articles->values()->each(function (Publication $article, int $position) use ($places, $actor) {
                $article->update($places[$article->submission_id] ?? ['seq' => count($places) + $position]);

                if ($article->wasChanged('section_id')) {
                    $this->changed->handle($article->unsetRelation('section'), $actor, isMetadata: false);
                }
            });

            $this->orderSections($issue, array_column($sections, 'sectionId'));
        });
    }

    /** Back to the order that the sections have in the journal. */
    public function resetSections(Issue $issue): void
    {
        $issue->customSectionOrder()->detach();
    }

    /** @param list<int> $sectionIds */
    private function orderSections(Issue $issue, array $sectionIds): void
    {
        $usual = $issue->context->sections()->whereKey($sectionIds)->orderBy('seq')->orderBy('section_id')->pluck('section_id')->all();

        // An issue without an order of its own follows the journal when that changes.
        $issue->customSectionOrder()->sync($usual === $sectionIds
            ? []
            : array_map(fn (int $position) => ['seq' => $position], array_flip($sectionIds)));
    }
}
