<?php

namespace App\Mail\Orcid;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'ORCID_REQUEST_AUTHOR_AUTHORIZATION',
    name: 'orcid.orcidRequestAuthorAuthorization.name',
    description: 'emails.orcidRequestAuthorAuthorization.description',
    to: [Role::Author],
)]
final class RequestOrcidAuthorization extends OrcidMail {}
