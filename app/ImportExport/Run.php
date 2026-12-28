<?php

namespace App\ImportExport;

use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use LogicException;

/** What an operation gets to work with: the journal, the files, the choices, and somebody to tell what happens. */
final readonly class Run
{
    /**
     * @param  User|null  $user  who started it, null in a command without a user
     * @param  array<string, mixed>  $options  by the names of Operation::options(), with the defaults
     * @param  list<int>|null  $ids  what was chosen, null for everything
     * @param  Closure(int, int|null): void  $onProgress
     */
    public function __construct(
        public Journal $journal,
        public ?User $user,
        public Report $report,
        public bool $inConsole,
        private array $options,
        private ?Selection $selection,
        private ?array $ids,
        private ?string $source,
        private ?string $target,
        private string $directory,
        private Closure $onProgress,
    ) {}

    public function option(string $name): mixed
    {
        return array_key_exists($name, $this->options) ? $this->options[$name] : throw new LogicException("There is no option [$name].");
    }

    /** Path of the file to import. Read it as a stream. */
    public function source(): string
    {
        return $this->source ?? throw new LogicException('Only an import has a source.');
    }

    /** Path of the file to write. Write it as a stream. */
    public function target(): string
    {
        return $this->target ?? throw new LogicException('Only an export has a target.');
    }

    /** For files that are not needed afterwards. It is deleted at the end. */
    public function temporaryDirectory(): string
    {
        File::ensureDirectoryExists($this->directory);

        return $this->directory;
    }

    /**
     * What was chosen, or everything. Read it with lazyById() or in chunks.
     *
     * @return Builder<Submission>|Builder<Issue>|Builder<User>
     */
    public function selection(): Builder
    {
        $query = ($this->selection ?? throw new LogicException('Nothing can be chosen for this operation.'))->of($this->journal);

        return $this->ids === null ? $query : $query->whereKey($this->ids);
    }

    /**
     * Call it after every record. It also tells the queue that the work goes on.
     *
     * @param  int|null  $total  if it is known
     */
    public function progress(int $done, ?int $total = null): void
    {
        ($this->onProgress)($done, $total);
    }
}
