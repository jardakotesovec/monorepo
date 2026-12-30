<?php

namespace App\Mail\Subscriptions;

use App\Models\InstitutionalSubscription;
use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Support\Html;

/** Who the institution is and how its readers are recognised. */
trait DescribesInstitution
{
    #[Variable('emailTemplate.variable.subscription.institutionName')]
    public function institutionName(): string
    {
        return (string) $this->institutional()?->institution?->name;
    }

    #[Variable('emailTemplate.variable.subscription.institutionMailingAddress')]
    public function institutionMailingAddress(): HtmlString
    {
        return new HtmlString(nl2br(Html::clean($this->institutional()?->mailing_address)));
    }

    #[Variable('emailTemplate.variable.subscription.domain')]
    public function domain(): string
    {
        return (string) $this->institutional()?->domain;
    }

    #[Variable('emailTemplate.variable.subscription.ipRanges')]
    public function ipRanges(): HtmlString
    {
        return new HtmlString(collect($this->institutional()?->institution?->ipRanges)
            ->map(fn (InstitutionIpRange $range) => e($range->ip_string))
            ->implode('<br>'));
    }

    private function institutional(): ?InstitutionalSubscription
    {
        return $this->subscription->loadMissing('institutionalSubscription.institution.ipRanges')->institutionalSubscription;
    }
}
