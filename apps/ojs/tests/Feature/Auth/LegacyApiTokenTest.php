<?php

namespace Tests\Feature\Auth;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Models\User;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** The API keys that were made before version 4. */
final class LegacyApiTokenTest extends TestCase
{
    use ReadsAuditLog, RefreshDatabase;

    private const string SECRET = 'the secret of the old installation';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        config(['pkp.legacy_secret' => self::SECRET]);
        $this->user = User::factory()->create(['api_key' => 'abc', 'api_key_enabled' => true]);
        $this->collectAuditLog();
    }

    public function test_an_old_key_still_works(): void
    {
        $this->withToken($this->token(['abc']))->getJson('/api/v2/journals')->assertOk();
        // Some were encoded twice.
        $this->withToken($this->token(['"abc"']))->getJson('/api/v2/journals')->assertOk();
    }

    /** @return iterable<string, array{array<mixed>, string, string}> */
    public static function forgeries(): iterable
    {
        yield 'signed with something else' => [['abc'], 'HS256', 'another secret'];
        yield 'signed with nothing' => [['abc'], 'HS256', ''];
        yield 'another algorithm' => [['abc'], 'none', self::SECRET];
        yield 'an unknown key' => [['abcd'], 'HS256', self::SECRET];
        yield 'no list' => [['key' => 'abc'], 'HS256', self::SECRET];
        yield 'not a text' => [[['abc']], 'HS256', self::SECRET];
    }

    /** @param array<mixed> $payload */
    #[DataProvider('forgeries')]
    public function test_a_forged_key_is_refused(array $payload, string $algorithm, string $secret): void
    {
        $this->withToken($this->token($payload, $algorithm, $secret))->getJson('/api/v2/journals')->assertUnauthorized();
        $this->assertAudited(AuditEvent::ApiTokenRefused);
    }

    public function test_a_key_ends_with_the_account_the_choice_of_the_user_and_the_secret(): void
    {
        $refuse = fn () => $this->withToken($this->token(['abc']))->getJson('/api/v2/journals')->assertUnauthorized();

        $this->user->update(['api_key_enabled' => false]);
        $refuse();
        $this->user->update(['api_key_enabled' => true, 'disabled' => true]);
        $refuse();
        $this->user->update(['disabled' => false]);
        config(['pkp.legacy_secret' => null]);
        $refuse();
    }

    /** @param array<mixed> $payload */
    private function token(array $payload, string $algorithm = 'HS256', string $secret = self::SECRET): string
    {
        $encode = fn (string $text) => rtrim(strtr(base64_encode($text), '+/', '-_'), '=');
        $content = $encode((string) json_encode(['typ' => 'JWT', 'alg' => $algorithm])).'.'.$encode((string) json_encode($payload));

        return "$content.".$encode(hash_hmac('sha256', $content, $secret, true));
    }
}
