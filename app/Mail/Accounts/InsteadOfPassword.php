<?php

namespace App\Mail\Accounts;

use App\Mail\Variable;
use Illuminate\Support\HtmlString;

/** Passwords are not sent. Where the text has one, the recipient gets the page to choose their own. */
trait InsteadOfPassword
{
    #[Variable('emailTemplate.variable.password')]
    public function password(): HtmlString
    {
        $url = e($this->page('login/lostPassword'));

        return new HtmlString("<a href=\"$url\">$url</a>");
    }
}
