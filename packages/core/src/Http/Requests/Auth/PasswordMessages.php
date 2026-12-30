<?php

namespace Pkp\Core\Http\Requests\Auth;

use Pkp\Core\Models\Site;

/** They stand in a list above the form too, so they have to name what they are about. */
trait PasswordMessages
{
    /** @return array<string, string> */
    protected function passwordMessages(): array
    {
        return [
            'password.confirmed' => __('user.register.form.passwordsDoNotMatch'),
            'password.min' => __('user.register.form.passwordLengthRestriction', ['length' => Site::current()->min_password_length]),
        ];
    }
}
