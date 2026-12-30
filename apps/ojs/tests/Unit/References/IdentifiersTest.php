<?php

namespace Tests\Unit\References;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\References\Identifiers;

final class IdentifiersTest extends TestCase
{
    /** @param array<string, string> $expected */
    #[DataProvider('references')]
    public function test_it_finds_identifiers_in_a_reference(string $reference, array $expected): void
    {
        $this->assertSame($expected, array_filter(new Identifiers()->in($reference)));
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function references(): iterable
    {
        yield 'nothing' => ['Smith, J. (2020). Whales 10(2), 1234/5.', []];
        yield 'doi as link' => ['Smith. https://doi.org/10.1002/tox.20155.', ['doi' => '10.1002/tox.20155']];
        yield 'doi with prefix' => ['Smith. doi: 10.1002/tox.20155, accessed', ['doi' => '10.1002/tox.20155']];
        yield 'doi in brackets' => ['Smith (doi:10.1002/tox.20155)', ['doi' => '10.1002/tox.20155']];
        yield 'encoded doi' => ['https://doi.org/10.1002/%28SICI%291097-0258', ['doi' => '10.1002/(SICI)1097-0258']];
        yield 'old doi' => ['doi:10.1002/(SICI)1097-0142(19960101)77:1<::AID-CNCR1>3.0.CO;2-3', ['doi' => '10.1002/(SICI)1097-0142(19960101)77:1<::AID-CNCR1>3.0.CO;2-3']];
        yield 'arxiv' => ['Smith. arXiv:2025.12345v2 [math]', ['arxiv' => '2025.12345v2']];
        yield 'handle' => ['Smith. https://hdl.handle.net/10023/abc', ['handle' => '10023/abc']];
        yield 'address' => ['Smith. https://www.example.org/a?b=c#d.', ['url' => 'https://www.example.org/a?b=c#d']];
        yield 'urn' => ['Smith. urn:nbn:de:101:1-2019072802401757702913', ['urn' => 'urn:nbn:de:101:1-2019072802401757702913']];
        yield 'two' => ['A https://doi.org/10.1234/x https://example.org/y', ['doi' => '10.1234/x', 'url' => 'https://example.org/y']];
    }

    #[DataProvider('identifiers')]
    public function test_it_reduces_the_identifier_of_a_dataset(DataIdentifierType $type, string $value, ?string $expected): void
    {
        $this->assertSame($expected, new Identifiers()->ofData($type, $value));
    }

    /** @return iterable<array{DataIdentifierType, string, string|null}> */
    public static function identifiers(): iterable
    {
        yield [DataIdentifierType::Doi, 'https://doi.org/10.5281/zenodo.1', '10.5281/zenodo.1'];
        yield [DataIdentifierType::Doi, '10.5281/zenodo.1', '10.5281/zenodo.1'];
        yield [DataIdentifierType::Doi, 'zenodo.1', null];
        yield [DataIdentifierType::Issn, '2167-8359', '2167-8359'];
        yield [DataIdentifierType::Issn, '21678359', null];
        yield [DataIdentifierType::Isbn, 'ISBN: 978-0-306-40615-7', '978-0-306-40615-7'];
        yield [DataIdentifierType::Pmid, 'https://pubmed.ncbi.nlm.nih.gov/12345678', '12345678'];
        yield [DataIdentifierType::Pmcid, 'PMC1234567', 'PMC1234567'];
        yield [DataIdentifierType::Uri, 'https://example.org/data/', 'https://example.org/data/'];
        yield [DataIdentifierType::Uri, 'javascript:alert(1)', null];
        yield [DataIdentifierType::Ark, 'ark:/12345/abc', 'ark:/12345/abc'];
        yield [DataIdentifierType::Ecli, 'ECLI:NL:HR:2020:1234', 'ECLI:NL:HR:2020:1234'];
        yield [DataIdentifierType::Accession, ' GSE1 ', 'GSE1'];
        yield [DataIdentifierType::Uuid, '550e8400-e29b-41d4-a716-446655440000', '550e8400-e29b-41d4-a716-446655440000'];
    }
}
