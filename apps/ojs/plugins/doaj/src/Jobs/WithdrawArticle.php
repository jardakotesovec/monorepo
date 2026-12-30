<?php

namespace Doaj\Jobs;

use Doaj\Article;
use Doaj\Articles;
use Doaj\DoajClient;
use Doaj\DoajRefused;
use Illuminate\Contracts\Queue\ShouldQueue;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;

/** Deletes the record of an article that is not online any more. If it fails, the next daily run tries it again. */
final class WithdrawArticle implements ShouldQueue
{
    use WorksOnArticle;

    public function handle(): void
    {
        $this->withVersion(function (Publication $version, Journal $journal) {
            $article = Article::of($version, $journal);
            $id = $article->recordId();

            if ($id === null || new Articles($journal)->standingFor($version) !== null) {
                return;
            }

            try {
                DoajClient::of($journal)->delete($id);
                $article->forgetRecord();
            } catch (DoajRefused $refusal) {
                // Nobody sees the status of what is offline, so it is for the log.
                report($refusal);
            }
        });
    }
}
