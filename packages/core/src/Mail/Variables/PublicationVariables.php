<?php

namespace Pkp\Core\Mail\Variables;

use Illuminate\Support\HtmlString;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Html;

final class PublicationVariables extends Variables
{
    public function __construct(private readonly Publication $publication)
    {
        parent::__construct($publication->loadMissing('submission.context')->submission->context);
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
        return $this->page(ApplicationDefinition::current()->workPath()."/{$this->publication->submission_id}/version/{$this->publication->id}");
    }
}
