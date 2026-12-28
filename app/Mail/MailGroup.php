<?php

namespace App\Mail;

/** Where an email belongs in the list of the journal's emails. */
enum MailGroup
{
    case Submission;
    case Review;
    case Copyediting;
    case Production;
    case Other;
}
