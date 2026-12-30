<?php

namespace Pkp\Core\Application;

/** Who publishes: a journal, a press, a server. The core calls it a context, and every table of the core points to this one. */
final readonly class ContextTable
{
    /** Its name in the addresses of the API. */
    public string $api;

    /** Where its files are, below the directory for files. */
    public string $directory;

    /**
     * @param  int  $assocType  its number in the assoc_type columns
     * @param  string  $query  its parameter in addresses of servers that have no paths, `?press=moss`
     * @param  string  $thumbnail  the setting with its picture in lists
     * @param  string  $works  the directory with the files of its submissions, below its own
     */
    public function __construct(
        public string $table,
        public string $key,
        public int $assocType,
        public string $query,
        public string $thumbnail,
        public string $works,
        ?string $api = null,
        ?string $directory = null,
    ) {
        $this->api = $api ?? $table;
        $this->directory = $directory ?? $table;
    }
}
