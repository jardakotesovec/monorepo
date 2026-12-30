<?php

namespace Pkp\Core\Xml;

use DOMDocument;
use DOMXPath;
use LibXMLError;

/**
 * Reads and checks XML. Nothing is ever loaded from another server: what a
 * document or a schema refers to has to be in the directory of the schema.
 */
final class XmlDocument
{
    /** What a service answers is small. */
    private const int LIMIT = 10_000_000;

    /** The answer of a service, or null if it is not XML. Entities are not replaced, and a DOCTYPE is refused. */
    public static function parse(string $xml): ?DOMXPath
    {
        if (strlen($xml) > self::LIMIT || trim($xml) === '') {
            return null;
        }

        $document = new DOMDocument;
        $errors = self::collectErrors(fn () => $document->loadXML($xml, LIBXML_NONET), []);

        return $errors !== [] || $document->documentElement === null || $document->doctype !== null ? null : new DOMXPath($document);
    }

    /**
     * A file of a user with its entities replaced, or null if it is not XML.
     *
     * @param  string  $directory  where the DTD that explains the entities can be. Nothing else is read
     */
    public static function read(string $xml, string $directory): ?DOMDocument
    {
        $document = new DOMDocument;
        $isRead = false;
        // Without LIBXML_PARSEHUGE there is an end to entities within entities.
        self::collectErrors(function () use ($document, $xml, &$isRead) {
            $isRead = $xml !== '' && $document->loadXML($xml, LIBXML_DTDLOAD | LIBXML_NOENT);
        }, self::files($directory));

        return $isRead ? $document : null;
    }

    /**
     * Check against an XML schema (XSD 1.0).
     *
     * @param  string  $schema  path of the file. Others that it imports are looked for beside and below it, by their file name
     * @return list<string> what is wrong, empty if the document is valid
     */
    public static function schemaErrors(string $xml, string $schema): array
    {
        $document = new DOMDocument;

        // PHP warns about a schema that cannot be used, and the reasons are among the errors.
        return self::collectErrors(fn () => $document->loadXML($xml, LIBXML_NONET | LIBXML_PARSEHUGE) && @$document->schemaValidate($schema), self::files(dirname($schema)));
    }

    /**
     * Check against the DTD that the document names in its DOCTYPE.
     *
     * @param  string  $directory  where the DTD and what belongs to it are
     * @return list<string>
     */
    public static function dtdErrors(string $xml, string $directory): array
    {
        $document = new DOMDocument;

        // libxml does not call the loader for an address on the internet with LIBXML_NONET. The loader itself keeps it off the network.
        return self::collectErrors(fn () => $document->loadXML($xml, LIBXML_DTDLOAD | LIBXML_DTDVALID | LIBXML_PARSEHUGE), self::files($directory));
    }

    /**
     * @param  callable(): mixed  $work
     * @param  array<string, string>  $files  paths by name
     * @return list<string>
     */
    private static function collectErrors(callable $work, array $files): array
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        $resolver = libxml_get_external_entity_loader();
        libxml_set_external_entity_loader(static fn (?string $public, ?string $system) => $files[basename(rawurldecode((string) $system))] ?? null);

        try {
            $work();

            return array_values(array_unique(array_map(
                fn (LibXMLError $error) => trim($error->message).($error->line > 0 ? " ($error->line)" : ''),
                array_filter(libxml_get_errors(), fn (LibXMLError $error) => $error->level > LIBXML_ERR_WARNING),
            )));
        } finally {
            libxml_clear_errors();
            libxml_set_external_entity_loader($resolver);
            libxml_use_internal_errors($previous);
        }
    }

    /** @return array<string, string> paths by name */
    private static function files(string $directory): array
    {
        $files = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[$file->getFilename()] ??= $file->getPathname();
        }

        return $files;
    }
}
