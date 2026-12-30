<?php

namespace Pkp\Core\Oai;

use Exception;

/** An answer that OAI-PMH calls an error. Harvesters may know the messages, so they stay as they were. */
final class OaiException extends Exception
{
    /** @param string $error e.g. "badArgument" */
    public function __construct(public readonly string $error, string $message)
    {
        parent::__construct($message);
    }

    public static function badVerb(): self
    {
        return new self('badVerb', 'Illegal OAI verb');
    }

    public static function badArgument(string $message): self
    {
        return new self('badArgument', $message);
    }

    public static function noRecords(): self
    {
        return new self('noRecordsMatch', 'No matching records in this repository');
    }

    public static function unknownId(): self
    {
        return new self('idDoesNotExist', 'No matching identifier in this repository');
    }

    public static function unknownFormat(): self
    {
        return new self('cannotDisseminateFormat', 'The requested metadataPrefix is not supported by this repository');
    }

    public static function badToken(): self
    {
        return new self('badResumptionToken', 'The requested resumptionToken is invalid or has expired');
    }
}
