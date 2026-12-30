<?php

namespace Pkp\Core\Mail\Orcid;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'ORCID_COLLECT_AUTHOR_ID',
    name: 'orcid.orcidCollectAuthorId.name',
    description: 'emails.orcidCollectAuthorId.description',
    to: [Role::Author],
)]
final class CollectOrcid extends OrcidMail {}
