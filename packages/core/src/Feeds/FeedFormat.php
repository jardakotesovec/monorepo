<?php

namespace Pkp\Core\Feeds;

/** The formats of feeds. The values are part of their addresses. */
enum FeedFormat: string
{
    case Atom = 'atom';
    case Rss2 = 'rss2';
    case Rss1 = 'rss';

    public function mimeType(): string
    {
        return match ($this) {
            self::Atom => 'application/atom+xml',
            self::Rss2 => 'application/rss+xml',
            self::Rss1 => 'application/rdf+xml',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Atom => 'Atom',
            self::Rss2 => 'RSS 2.0',
            self::Rss1 => 'RSS 1.0',
        };
    }

    public function write(Feed $feed): string
    {
        return match ($this) {
            self::Atom => new AtomWriter()->write($feed),
            self::Rss2 => new Rss2Writer()->write($feed),
            self::Rss1 => new Rss1Writer()->write($feed),
        };
    }
}
