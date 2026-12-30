<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_with_username_or_email_in_any_case(): void
    {
        $user = User::factory()->create(['username' => 'AnaSilva', 'email' => 'Ana@example.org', 'password' => 'correct horse']);

        foreach (['anasilva', 'ANASILVA', 'ana@example.org'] as $login) {
            $this->assertTrue(Auth::guard('web')->attempt(['login' => $login, 'password' => 'correct horse']), $login);
            $this->assertTrue(Auth::user()->is($user));
        }

        $this->assertFalse(Auth::guard('web')->attempt(['login' => 'anasilva', 'password' => 'wrong']));
    }

    public function test_very_old_passwords_work_once_more_and_are_replaced(): void
    {
        foreach (['md5', 'sha1'] as $algorithm) {
            $user = User::factory()->create(['username' => "old$algorithm"]);
            DB::table('users')->where('user_id', $user->id)->update(['password' => hash($algorithm, "old{$algorithm}secret")]);

            $this->assertFalse(Auth::guard('web')->attempt(['login' => "old$algorithm", 'password' => 'other']));
            $this->assertTrue(Auth::guard('web')->attempt(['login' => "old$algorithm", 'password' => 'secret']));
            $this->assertTrue(password_verify('secret', $user->fresh()->password));
        }
    }

    public function test_a_disabled_account_is_out_at_once(): void
    {
        $user = User::factory()->create();
        Auth::guard('web')->login($user);
        $user->update(['disabled' => true]);

        $this->assertNull(Auth::guard('web')->getProvider()->retrieveById($user->id));
    }
}
