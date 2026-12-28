<?php

namespace Crossref\Xml;

use App\Models\Journal;
use App\Xml\XmlBuilder;
use Closure;
use Crossref\Account;

/** The envelope of a deposit in version 5.5.0 of Crossref's schema. */
final class Batch
{
    private const string NAMESPACE = 'http://www.crossref.org/schema/5.5.0';

    /**
     * @param  string  $id  how Crossref will call the deposit in its answers
     * @param  Closure(XmlBuilder): mixed  $records  only one kind of them: articles and issues, or reviews
     */
    public static function write(Journal $journal, Account $account, string $id, Closure $records): string
    {
        $xml = new XmlBuilder;

        $xml->group('doi_batch', [
            'xmlns' => self::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xmlns:jats' => 'http://www.ncbi.nlm.nih.gov/JATS1',
            'xmlns:ai' => 'http://www.crossref.org/AccessIndicators.xsd',
            'xmlns:fr' => 'http://www.crossref.org/fundref.xsd',
            'xmlns:rel' => 'http://www.crossref.org/relations.xsd',
            'version' => '5.5.0',
            'xsi:schemaLocation' => self::NAMESPACE.' https://www.crossref.org/schemas/crossref5.5.0.xsd',
        ], function () use ($xml, $journal, $account, $id, $records) {
            $xml->group('head', [], function () use ($xml, $journal, $account, $id) {
                $xml->leaf('doi_batch_id', $id);
                // Of two records of a DOI Crossref keeps the one with the higher number.
                $xml->leaf('timestamp', now()->format('YmdHisv'));
                $xml->group('depositor', [], fn () => $xml
                    ->leaf('depositor_name', $account->depositorName)
                    ->leaf('email_address', $account->depositorEmail));
                $xml->leaf('registrant', $journal->publisher_institution);
            });
            $xml->group('body', [], fn () => $records($xml));
        });

        return $xml->toString();
    }
}
