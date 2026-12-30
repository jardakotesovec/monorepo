<?php

namespace Doaj;

use Closure;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Core\Xml\XmlDocument;

/** The file that DOAJ takes, and its rules, which come with the plugin. */
final class Schema
{
    public const string DIRECTORY = __DIR__.'/../schema';

    /** @param Closure(): mixed $records writes them */
    public static function file(XmlBuilder $xml, Closure $records): XmlBuilder
    {
        return $xml->group('records', [
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:noNamespaceSchemaLocation' => 'http://doaj.org/static/doaj/doajArticles.xsd',
        ], $records);
    }

    /** @return list<string> what is wrong with one record */
    public static function errors(Record $record): array
    {
        $xml = new XmlBuilder;

        return XmlDocument::schemaErrors(self::file($xml, fn () => $record->write($xml))->toString(), self::DIRECTORY.'/doajArticles.xsd');
    }
}
