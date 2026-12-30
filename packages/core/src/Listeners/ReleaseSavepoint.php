<?php

namespace Pkp\Core\Listeners;

use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;

/**
 * A transaction within another one begins with a savepoint, and Laravel never says that it is not needed any more, whether it
 * was committed or rolled back. PostgreSQL puts the next one into it and holds a lock for each: a long import would become
 * slower and slower, and take all the locks that the databases of the server have together. MySQL replaces a savepoint by the
 * next one with the same name.
 */
final readonly class ReleaseSavepoint
{
    public function handle(TransactionCommitted|TransactionRolledBack $event): void
    {
        $level = $event->connection->transactionLevel();

        if ($level > 0 && $event->connection->getDriverName() === 'pgsql') {
            $event->connection->getPdo()->exec('release savepoint trans'.($level + 1));
        }
    }
}
