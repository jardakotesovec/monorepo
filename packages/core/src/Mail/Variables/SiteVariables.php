<?php

namespace Pkp\Core\Mail\Variables;

use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Site;

final class SiteVariables extends Variables
{
    public function __construct(private readonly Site $site)
    {
        parent::__construct(null);
    }

    #[Variable('emailTemplate.variable.site.siteTitle')]
    public function siteTitle(): string
    {
        return (string) $this->site->title;
    }

    #[Variable('emailTemplate.variable.site.siteContactName')]
    public function siteContactName(): string
    {
        return (string) $this->site->contact_name;
    }

    #[Variable('emailTemplate.variable.site.siteContactEmail')]
    public function siteContactEmail(): string
    {
        return (string) $this->site->contact_email;
    }

    #[Variable('emailTemplate.variable.site.siteSignature')]
    public function siteSignature(): HtmlString
    {
        return new HtmlString('<p>'.e($this->siteContactName()).'<br>'.e($this->siteTitle()).'</p>');
    }
}
