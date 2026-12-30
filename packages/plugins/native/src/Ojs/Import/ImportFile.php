<?php

namespace NativeXml\Ojs\Import;

use NativeXml\Import\ImportFile as SharedImport;
use NativeXml\Ojs\ArticleFormat;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Xml\Marker;

/** Reads articles, by themselves or in their issues. */
final class ImportFile extends SharedImport
{
    public function __construct(private readonly IssueReader $issues, private readonly Articles $articles) {}

    public function run(Run $run): void
    {
        $session = $this->open($run, ['issues', 'issue', 'articles', 'article'], ['issues', 'issue', 'articles'], ArticleFormat::ELEMENTS);

        // What comes before the articles of an issue, read so far. Then the issue itself.
        $head = null;
        $issue = null;

        foreach ($this->parts($session) as $part) {
            if ($part instanceof Marker) {
                if ($part->begins('issue')) {
                    [$head, $issue] = [$part->element, null];
                } elseif ($head !== null && ($part->begins('articles') || $part->ends('issue'))) {
                    $issue = $this->attempt($session, fn () => $this->issues->take($head, $session));
                    $head->discard();
                    $head = null;
                }

                $issue = $part->ends('issue') ? null : $issue;
            } elseif ($part->name === 'article') {
                $this->attempt($session, fn () => $this->articles->take($part, $issue, $session));
                $part->discard();
            } elseif ($head !== null) {
                $head->children[] = $part;
            } else {
                $this->skip($part, $session);
            }
        }
    }
}
