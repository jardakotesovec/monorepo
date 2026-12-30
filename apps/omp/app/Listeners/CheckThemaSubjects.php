<?php

namespace App\Listeners;

use App\Onix\Thema;
use App\Onix\ThemaSubjects;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Events\CheckingMetadata;
use Pkp\Core\Events\CheckingSubmission;
use Pkp\Core\Support\Term;

/** What a press that uses Thema expects of the subjects of a book. */
final readonly class CheckThemaSubjects
{
    public function __construct(private Thema $thema, private ThemaSubjects $subjects) {}

    public function handle(CheckingMetadata|CheckingSubmission $event): void
    {
        $publication = $event instanceof CheckingMetadata ? $event->publication : $event->submission->currentPublication;
        $press = $publication->submission->context;

        if (! $this->subjects->isUsed($press, VocabularyType::Subjects)) {
            return;
        }

        foreach ($publication->subjects->all() as $locale => $terms) {
            foreach ($this->mistakes(collect($terms), $this->subjects->isExclusive($press)) as $message) {
                $event->problems->add("subjects.$locale", $message);
            }
        }
    }

    /**
     * @param  Collection<int, Term>  $terms
     * @return iterable<string>
     */
    private function mistakes(Collection $terms, bool $isExclusive): iterable
    {
        [$subjects, $words] = $terms->partition(fn (Term $term) => $term->source === Thema::SOURCE && $term->identifier !== null);
        [$known, $unknown] = $subjects->pluck('identifier')->partition($this->thema->has(...));

        foreach ($unknown as $code) {
            yield __('manager.setup.metadata.subjects.thema.unknownCode', ['code' => $code]);
        }

        foreach ($this->thema->overlaps($known->all()) as [$ancestor, $descendant]) {
            yield __('manager.setup.metadata.subjects.thema.ancestorConflict', ['ancestor' => $ancestor, 'descendant' => $descendant]);
        }

        if ($isExclusive && $words->isNotEmpty()) {
            yield __('manager.setup.metadata.subjects.thema.invalid', ['subjects' => $words->pluck('name')->implode(', ')]);
        }
    }
}
