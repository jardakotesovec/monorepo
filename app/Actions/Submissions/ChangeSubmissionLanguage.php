<?php

namespace App\Actions\Submissions;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Publications\MarkPublicationChanged;
use App\Exceptions\StateConflict;
use App\Models\Affiliation;
use App\Models\Contributor;
use App\Models\Model;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Says that a submission is in another language than it was entered in. Names
 * of people and files are taken over, so that nothing required is missing.
 */
final readonly class ChangeSubmissionLanguage
{
    use LocksSubmission;

    public function __construct(private MarkPublicationChanged $mark) {}

    /** @param array<string, mixed> $texts title, abstract etc. in the new language, by attribute of the publication */
    public function handle(Submission $submission, string $locale, array $texts, ?User $actor): void
    {
        DB::transaction(function () use ($submission, $locale, $texts, $actor) {
            $this->lock($submission);

            if (! self::isPossible($submission)) {
                throw new StateConflict('language_is_fixed', __('api.submission.403.cantChangeSubmissionLanguage'));
            }

            $former = $submission->locale;
            $submission->update(['locale' => $locale]);

            $publication = $submission->publications()->firstOrFail();
            $publication->patch(array_map(fn (mixed $text) => [$locale => $text], $texts))->save();

            $submission->files()->get()->each(fn (SubmissionFile $file) => $this->takeOver($file, ['name'], $former, $locale));
            $publication->contributors()->with('affiliations')->get()->each(function (Contributor $contributor) use ($former, $locale) {
                $this->takeOver($contributor, ['given_name', 'family_name', 'preferred_public_name', 'organization_name'], $former, $locale);
                $contributor->affiliations->each(fn (Affiliation $affiliation) => $this->takeOver($affiliation, ['name'], $former, $locale));
            });

            $this->mark->handle($publication, $actor);
        });
    }

    /** Once there are several versions, or one that is online or scheduled, others rely on the language. */
    public static function isPossible(Submission $submission): bool
    {
        $publications = $submission->publications;

        return $publications->count() === 1 && ! $publications->first()->status->isLocked();
    }

    /** @param list<string> $fields */
    private function takeOver(Model $model, array $fields, string $from, string $to): void
    {
        // A name that exists in the new language is complete there: somebody can have no family name.
        if (blank($model->getAttribute($fields[0])->in($from)) || filled($model->getAttribute($fields[0])->in($to))) {
            $fields = array_diff($fields, ['given_name', 'family_name']);
        }

        foreach ($fields as $field) {
            $value = $model->getAttribute($field);

            if (blank($value->in($to)) && filled($value->in($from))) {
                $model->patch([$field => [$to => $value->in($from)]]);
            }
        }

        $model->save();
    }
}
