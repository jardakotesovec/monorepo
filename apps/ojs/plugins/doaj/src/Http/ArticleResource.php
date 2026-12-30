<?php

namespace Doaj\Http;

use Doaj\Article;
use Doaj\Status;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Html;

/** @mixin Publication */
final class ArticleResource extends Resource
{
    public function toArray(Request $request): array
    {
        $article = Article::of($this->resource, $this->submission->context);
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
