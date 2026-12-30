<?php

namespace Pkp\Core\Enums;

/** How much a contributor did in a CRediT role, compared with the others. */
enum CreditDegree: string
{
    case Lead = 'LEAD';
    case Equal = 'EQUAL';
    case Supporting = 'SUPPORTING';

    public function label(): string
    {
        return __(match ($this) {
            self::Lead => 'submission.submit.creditRoles.degrees.lead',
            self::Equal => 'submission.submit.creditRoles.degrees.equal',
            self::Supporting => 'submission.submit.creditRoles.degrees.supporting',
        });
    }
}
