<?php

namespace Pkp\Core\Enums;

/** What the terms of a vocabulary are used for. Stored in controlled_vocabs.symbolic. */
enum VocabularyType: string
{
    case Keywords = 'submissionKeyword';
    case Subjects = 'submissionSubject';
    case Disciplines = 'submissionDiscipline';
    case SupportingAgencies = 'submissionAgency';

    /** What reviewers are interested in. One vocabulary for the whole site. */
    case ReviewingInterests = 'interest';
}
