<?php

namespace Pkp\Core\Mail\Orcid;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'ORCID_REQUEST_UPDATE_SCOPE',
    name: 'orcid.orcidRequestUpdateScope.name',
    description: 'emails.orcidRequestUpdateScope.description',
    to: [Role::Author, Role::Reviewer],
)]
final class RequestOrcidScopeUpdate extends OrcidMail {}
