<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;

/** For what an administrator does in a browser after having entered the password. */
trait ActsAsSiteAdmin
{
    protected function actAsSiteAdmin(): User
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);

        $this->actingAs($admin, 'web')
            ->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])
            ->withHeader('Origin', config('app.url'));

        return $admin;
    }
}
