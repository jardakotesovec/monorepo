<?php

namespace Pkp\Core\Mail\Orcid;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'ORCID_REQUEST_AUTHOR_AUTHORIZATION',
    name: 'orcid.orcidRequestAuthorAuthorization.name',
    description: 'emails.orcidRequestAuthorAuthorization.description',
    to: [Role::Author],
)]
final class RequestOrcidAuthorization extends OrcidMail {}
