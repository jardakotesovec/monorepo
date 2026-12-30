<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Filesystem\Filesystem;
use Pkp\Core\OpenApi\Document;

final class WriteApiDocument extends ApplicationCommand
{
    protected $signature = 'app:api:document {file : Where to write it, e.g. openapi.json}';

    protected $description = 'Write the description of the API as an OpenAPI document';

    public function handle(Document $document, Filesystem $files): int
    {
        ini_set('memory_limit', '1G');
        $files->put($this->argument('file'), json_encode($document->make(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n");
        $this->components->info('Written: '.$this->argument('file'));

        return self::SUCCESS;
    }
}
