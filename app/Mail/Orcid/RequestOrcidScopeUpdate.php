<?php

namespace App\Mail\Orcid;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'ORCID_REQUEST_UPDATE_SCOPE',
    name: 'orcid.orcidRequestUpdateScope.name',
    description: 'emails.orcidRequestUpdateScope.description',
    to: [Role::Author, Role::Reviewer],
)]
final class RequestOrcidScopeUpdate extends OrcidMail {}
