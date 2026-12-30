<?php

namespace Pkp\Core\Enums;

use Illuminate\Support\Str;

/** Why a new version was published. The values are those of Crossref. */
enum UpdateType: string
{
    case Addendum = 'addendum';
    case Clarification = 'clarification';
    case Correction = 'correction';
    case Corrigendum = 'corrigendum';
    case Erratum = 'erratum';
    case ExpressionOfConcern = 'expression_of_concern';
    case NewEdition = 'new_edition';
    case NewVersion = 'new_version';
    case PartialRetraction = 'partial_retraction';
    case Removal = 'removal';
    case Retraction = 'retraction';
    case Withdrawal = 'withdrawal';

    public function label(): string
    {
        return __('publication.updateType.'.Str::camel($this->name));
    }
}
