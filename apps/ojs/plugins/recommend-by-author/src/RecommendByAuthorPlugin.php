<?php

namespace RecommendByAuthor;

use App\Queries\Articles;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Queries\WorkPage;

final class RecommendByAuthorPlugin extends Plugin
{
    private const string PAGE = 'articlesBySameAuthorPage';

    private const int PER_PAGE = 10;

    public function boot(): void
    {
        $this->fill('work.footer', 'recommend-by-author::articles', fn (WorkPage $work) => $this->articles($work));
    }

    /** @return array<string, mixed>|null */
    private function articles(WorkPage $article): ?array
    {
        $people = $article->publication->contributors
            ->filter(fn (Contributor $person) => filled($person->orcid) || filled($person->family_name->best()));

        if ($people->isEmpty()) {
            return null;
        }

        $submission = $article->submission;
        $articles = $this->app->make(Articles::class)->latest($submission->context)
            ->where('publications.submission_id', '!=', $submission->id)
            ->whereHas('contributors', fn (Builder $contributors) => $contributors->where(function (Builder $same) use ($people) {
                foreach ($people as $person) {
                    $same->orWhere(fn (Builder $contributor) => $this->isSamePerson($contributor, $person));
                }
            }))
            ->reorder()
            ->orderByRaw('coalesce(('.SubmissionMetric::query()->selectRaw('sum(metric)')
                ->whereColumn('metrics_submission.submission_id', 'publications.submission_id')->toSql().'), 0) desc')
            ->orderByDesc('publications.publication_id')
            ->paginate(self::PER_PAGE, pageName: self::PAGE)
            ->withPath($article->publication->url());

        return $articles->isEmpty() ? null : ['articles' => $articles];
    }

    /**
     * Authors have no record of their own. An ORCID iD is certain, equal names are likely.
     *
     * @param  Builder<Contributor>  $contributor
     */
    private function isSamePerson(Builder $contributor, Contributor $person): void
    {
        $has = fn (Builder $query, string $setting, string $value) => $query
            ->whereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', $setting)->where('setting_value', $value));

        if (filled($person->orcid)) {
            $contributor->orWhere(fn (Builder $query) => $has($query, 'orcid', $person->orcid));
        }

        $family = $person->family_name->best();
        $given = $person->given_name->best();

        if (filled($family) && filled($given)) {
            $contributor->orWhere(fn (Builder $query) => $has($has($query, 'familyName', $family), 'givenName', $given));
        }
    }
}
