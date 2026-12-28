<?php

namespace Funding;

/** `FundingPlugin::boot()` says who has it. */
enum FundingPermission: string
{
    case ConfirmGrants = 'confirmGrants';
}
