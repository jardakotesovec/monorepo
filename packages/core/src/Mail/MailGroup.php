<?php

namespace Pkp\Core\Mail;

/** Where an email belongs in the list of the context's emails. */
enum MailGroup
{
    case Submission;
    case Review;
    case Copyediting;
    case Production;
    case Other;
}
