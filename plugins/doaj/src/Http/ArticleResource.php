<?php

namespace Doaj\Http;

use App\Http\Resources\Resource;
use App\Models\Publication;
use App\Support\Html;
use Doaj\Article;
use Doaj\Status;
use Illuminate\Http\Request;

/** @mixin Publication */
final class ArticleResource extends Resource
{
    public function toArray(Request $request): array
    {
        $article = Article::of($this->resource, $this->submission->journal);
        $status = $article->status();

        return [
            'publicationId' => $this->id,
            'submissionId' => $this->submission_id,
            'title' => Html::text($this->fullTitle()),
            'authorsShort' => $this->authorsShort(),
            'version' => $this->versionName(),
            'issue' => $this->issue === null ? null : ['id' => $this->issue->id, 'identification' => $this->issue->identification()],
            'status' => $this->enum($status),
            'statusLabel' => $status->label(),
            'message' => $article->message(),
            'recordUrl' => $status === Status::Registered && $article->recordId() !== null ? 'https://doaj.org/article/'.rawurlencode($article->recordId()) : null,
        ];
    }
}
