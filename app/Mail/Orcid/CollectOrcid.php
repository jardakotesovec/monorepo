<?php

namespace App\Mail\Orcid;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'ORCID_COLLECT_AUTHOR_ID',
    name: 'orcid.orcidCollectAuthorId.name',
    description: 'emails.orcidCollectAuthorId.description',
    to: [Role::Author],
)]
final class CollectOrcid extends OrcidMail {}
