<?php

namespace Doaj\Jobs;

use Doaj\Article;
use Doaj\DoajClient;
use Doaj\DoajRefused;
use Doaj\Record;
use Doaj\Status;
use Illuminate\Contracts\Queue\ShouldQueue;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Throwable;

/** Tells DOAJ about one article, and notes the answer. */
final class RegisterArticle implements ShouldQueue
{
    use WorksOnArticle;

    public function handle(): void
    {
        $this->withVersion(function (Publication $version, Journal $journal) {
            $article = Article::of($version, $journal);

            // Somebody has marked it as registered, or it went offline.
            if ($article->status() !== Status::Submitted || ! $version->isPublished()) {
                return;
            }

            $record = new Record($version);
            $client = DoajClient::of($journal);

            try {
                if ($article->hasMoved($record->doi(), $record->url())) {
                    $client->delete($article->recordId());
                    $article->forgetRecord();
                }

                $article->registered($client->save($record->toArray()), $record->doi(), $record->url());
            } catch (DoajRefused $refusal) {
                // It is nothing for the list of failed jobs: who can correct it reads it in the list of articles.
                $article->failed($refusal->getMessage());
            }
        });
    }

    public function failed(?Throwable $exception): void
    {
        $this->withVersion(function (Publication $version, Journal $journal) {
            $article = Article::of($version, $journal);

            if ($article->status() === Status::Submitted) {
                $article->failed(__('plugins.importexport.doaj.error.unavailable'));
            }
        });
    }
}
