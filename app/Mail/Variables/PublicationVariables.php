<?php

namespace App\Mail\Variables;

use App\Mail\Variable;
use App\Models\Publication;
use App\Support\Html;
use Illuminate\Support\HtmlString;

final class PublicationVariables extends Variables
{
    public function __construct(private readonly Publication $publication)
    {
        parent::__construct($publication->loadMissing('submission.journal')->submission->journal);
    }

    #[Variable('emailTemplate.variable.publication.publicationId')]
    public function publicationId(): string
    {
        return (string) $this->publication->id;
    }

    #[Variable('emailTemplate.variable.publication.publicationTitle')]
    public function publicationTitle(): HtmlString
    {
        return new HtmlString(Html::inline($this->publication->fullTitle()));
    }

    #[Variable('emailTemplate.variable.publication.publicationAbstract')]
    public function publicationAbstract(): HtmlString
    {
        return new HtmlString(Html::clean($this->publication->abstract->best()));
    }

    #[Variable('emailTemplate.variable.publication.publicationPublishedUrl')]
    public function publicationPublishedUrl(): string
    {
        return $this->page("article/view/{$this->publication->submission_id}/version/{$this->publication->id}");
    }
}
