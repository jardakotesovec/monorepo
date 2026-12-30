<?php

namespace Pkp\Core\Tests\Installation;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDO;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Installation\Requirements;
use Pkp\Core\Testing\TestCase;

final class RequirementsTest extends TestCase
{
    #[TestWith(['PostgreSQL', '12.22 (Debian 12.22-1.pgdg120+1)', '13.0 (Debian 13.0-1.pgdg100+1)', '13'])]
    #[TestWith(['MySQL', '5.7.44-log', '8.0.11', '8.0'])]
    #[TestWith(['MariaDB', '10.5.29', '10.6.0', '10.6'])]
    public function test_an_old_database_is_refused(string $name, string $old, string $new, string $oldest): void
    {
        $this->useDatabase($name, $old);
        $this->assertSame(["The database is $name $old, but $oldest or later is needed."], app(Requirements::class)->missing());

        $this->useDatabase($name, $new);
        $this->assertSame([], app(Requirements::class)->missing());
    }

    public function test_redis_is_only_needed_by_who_uses_it(): void
    {
        $this->assertSame([], app(Requirements::class)->missing());

        foreach (['cache.default', 'queue.default', 'session.driver'] as $setting) {
            $before = config($setting);
            config([$setting => 'redis']);
            $this->assertSame(extension_loaded('redis') ? [] : ['The PHP extension redis is missing.'], app(Requirements::class)->missing());
            config([$setting => $before]);
        }
    }

    /** One that nobody has here. */
    private function useDatabase(string $name, string $version): void
    {
        DB::extend('elsewhere', fn () => new class($name, $version) extends Connection
        {
            public function __construct(private readonly string $title, private readonly string $version)
            {
                parent::__construct(fn (): PDO => throw new \LogicException('Nobody has to ask it for more.'), config: ['driver' => 'pgsql']);
            }

            public function getDriverTitle(): string
            {
                return $this->title;
            }

            public function getServerVersion(): string
            {
                return $this->version;
            }
        });
        DB::purge('elsewhere');
        config(['database.default' => 'elsewhere', 'database.connections.elsewhere' => []]);
    }
}
