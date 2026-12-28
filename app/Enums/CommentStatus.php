<?php

namespace App\Enums;

enum CommentStatus: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';

    /** A moderator decided that nobody but the writer sees it. */
    case Hidden = 'hidden';
}
