<?php

namespace Pkp\Core\Models\Concerns;

/** For models with the fields given_name and family_name. */
trait HasPersonName
{
    /** Both from the same language: the given one if the person has a name in it. Null for who has no given name. */
    protected function givenAndFamilyName(?string $locale = null): ?string
    {
        $locale = $this->given_name->bestLocale($locale);

        return $locale === null ? null : trim("{$this->given_name->in($locale)} {$this->family_name->in($locale)}");
    }
}
