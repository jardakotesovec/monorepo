<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Upgrade\CharacterSet;

final class ConvertToUtf8mb4 extends ApplicationCommand
{
    protected $signature = 'app:database:utf8mb4
        {--force : Run without asking}';

    protected $description = 'Let the tables of version 3 in MySQL or MariaDB store every character, also emoji';

    public function handle(CharacterSet $characters): int
    {
        $tables = $characters->oldTables();

        if ($tables !== [] && ! $this->option('force') && ! $this->confirm('This writes '.count($tables).' tables anew. Is the site down, and do you have a backup of the database?')) {
            $this->components->warn('Nothing was changed. Without a terminal, --force says that there is a backup.');

            return self::FAILURE;
        }

        if ($refused = $this->convert($characters, $tables)) {
            $this->components->error('These tables are as they were. A "duplicate entry" means that two values count as the same now, such as "strasse" and "straße". Change one of them and run this again:');
            $this->components->bulletList($refused);

            return self::FAILURE;
        }

        $this->components->info('Every table can store every character.');

        // The connection has to be as the tables are, whoever has converted them.
        if (DB::getDriverName() !== 'pgsql' && DB::getConfig('charset') !== CharacterSet::NAME) {
            $this->components->warn('Write these lines into .env in place of the old ones, then run php artisan optimize:clear and php artisan queue:restart:');
            $this->line('DB_CHARSET='.CharacterSet::NAME);
            $this->line('DB_COLLATION='.$characters->collation());
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $tables
     * @return list<string> what MySQL or MariaDB said against it
     */
    private function convert(CharacterSet $characters, array $tables): array
    {
        $refused = [];

        foreach ($tables as $table) {
            try {
                $this->components->task($table, fn () => $characters->convert($table));
            } catch (QueryException $exception) {
                $refused[] = "$table: ".Str::before($exception->getMessage(), ' (Connection:');
            }
        }

        return $refused;
    }
}
