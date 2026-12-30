<?php

namespace Pkp\Core\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\SearchPhrase;

/**
 * Finds submissions by what somebody types into a search field above a list.
 * Every word has to occur somewhere, in any version. The public search is a
 * SearchEngine.
 *
 * The conditions are not written with whereHas(): several of those with an
 * "or" would be evaluated for each submission again.
 */
final class SubmissionFinder
{
    private const array TITLES = ['title', 'subtitle', 'prefix'];

    private const array NAMES = ['givenName', 'familyName', 'preferredPublicName', 'organizationName', 'orcid'];

    /**
     * For the editorial team: number, title, abstract, keywords, contributors
     * or DOI. Whoever reviews a submission without knowing the authors does
     * not find it by their names, as that would tell.
     *
     * @param  Builder<Submission>  $submissions  of the context
     * @return Builder<Submission>
     */
    public function matching(Builder $submissions, Context $context, User $user, ?string $phrase): Builder
    {
        foreach (SearchPhrase::words($phrase) as $word) {
            if (preg_match('~^(?:https?://(?:dx\.)?doi\.org/)?(10\.\d+/.*)$~i', $word, $match)) {
                $this->withDoi($submissions, SearchPhrase::startingWith($match[1]));

                continue;
            }

            $pattern = SearchPhrase::containing($word);
            $submissions->where(fn (Builder $query) => $this->orNumber($query, $word)
                ->orWhereIn('submissions.submission_id', $this->byText($context, [...self::TITLES, 'abstract'], $pattern))
                ->orWhereIn('submissions.submission_id', $this->byTerm($context, $pattern))
                ->orWhere(fn (Builder $query) => $query
                    ->whereIn('submissions.submission_id', $this->byContributor($context, $pattern))
                    ->whereNotIn('submissions.submission_id', ReviewAssignment::query()->active()->hidingAuthors()
                        ->where('reviewer_id', $user->id)
                        ->select('submission_id'))));
        }

        return $submissions;
    }

    /**
     * For authors and reviewers: number or title only.
     *
     * @param  Builder<Submission>  $submissions  of the context
     * @return Builder<Submission>
     */
    public function matchingTitle(Builder $submissions, Context $context, ?string $phrase): Builder
    {
        foreach (SearchPhrase::words($phrase) as $word) {
            $submissions->where(fn (Builder $query) => $this->orNumber($query, $word)
                ->orWhereIn('submissions.submission_id', $this->byText($context, self::TITLES, SearchPhrase::containing($word))));
        }

        return $submissions;
    }

    /**
     * @param  Builder<Submission>  $query
     * @return Builder<Submission>
     */
    private function orNumber(Builder $query, string $word): Builder
    {
        return $query->when(SearchPhrase::isNumber($word), fn (Builder $query) => $query->orWhere('submissions.submission_id', (int) $word));
    }

    /**
     * Of a version or of anything that belongs to it.
     *
     * @param  Builder<Submission>  $submissions
     */
    private function withDoi(Builder $submissions, string $pattern): void
    {
        $relations = array_filter(DoiSettings::possibleTypes(), fn (?string $relation) => str_starts_with((string) $relation, 'publications'));

        $submissions->where(function (Builder $query) use ($relations, $pattern) {
            foreach ($relations as $relation) {
                $query->orWhereHas("$relation.doi", fn (Builder $dois) => $dois->whereLike('doi', $pattern));
            }
        });
    }

    /** @param list<string> $settings */
    private function byText(Context $context, array $settings, string $pattern): QueryBuilder
    {
        return $this->publications($context)
            ->join('publication_settings', 'publication_settings.publication_id', 'publications.publication_id')
            ->whereIn('publication_settings.setting_name', $settings)
            ->whereLike('publication_settings.setting_value', $pattern);
    }

    private function byTerm(Context $context, string $pattern): QueryBuilder
    {
        return $this->publications($context)
            ->join('controlled_vocabs', 'controlled_vocabs.assoc_id', 'publications.publication_id')
            ->join('controlled_vocab_entries', 'controlled_vocab_entries.controlled_vocab_id', 'controlled_vocabs.controlled_vocab_id')
            ->join('controlled_vocab_entry_settings', 'controlled_vocab_entry_settings.controlled_vocab_entry_id', 'controlled_vocab_entries.controlled_vocab_entry_id')
            ->where('controlled_vocabs.assoc_type', new Publication()->getMorphClass())
            ->where('controlled_vocab_entry_settings.setting_name', 'name')
            ->whereLike('controlled_vocab_entry_settings.setting_value', $pattern);
    }

    private function byContributor(Context $context, string $pattern): QueryBuilder
    {
        return $this->publications($context)
            ->join('authors', 'authors.publication_id', 'publications.publication_id')
            ->join('author_settings', 'author_settings.author_id', 'authors.author_id')
            ->whereIn('author_settings.setting_name', self::NAMES)
            ->whereLike('author_settings.setting_value', $pattern);
    }

    /** The ids of the submissions, to look into what belongs to their versions. */
    private function publications(Context $context): QueryBuilder
    {
        return DB::table('publications')
            ->join('submissions as of_journal', 'of_journal.submission_id', 'publications.submission_id')
            ->where('of_journal.context_id', $context->id)
            ->select('publications.submission_id');
    }
}
