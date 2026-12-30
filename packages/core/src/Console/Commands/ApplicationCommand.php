<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;

/** A command that every application has under its own name: `app:install` is ojs:install in OJS. */
abstract class ApplicationCommand extends Command
{
    public function __construct()
    {
        $this->signature = self::named(Str::after($this->signature, 'app:'));

        parent::__construct();
    }

    /** What it is called here, to run it or to tell somebody about it. */
    final public static function named(string $command): string
    {
        return config('pkp.app').":$command";
    }
}
