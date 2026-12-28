<?php

namespace PublicationFacts;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Lists of journals that can be asked whether they know one. */
enum Index: string
{
    case Doaj = 'doaj';
    case Medline = 'medline';
    case Latindex = 'latindex';

    public function setting(): string
    {
        return "include_$this->value";
    }

    public function abbreviation(): string
    {
        return ['doaj' => 'DOAJ', 'medline' => 'M', 'latindex' => 'L'][$this->value];
    }

    public function title(): string
    {
        return ['doaj' => 'Directory of Open Access Journals', 'medline' => 'MEDLINE', 'latindex' => 'Latindex'][$this->value];
    }

    /** Where readers find the journal. */
    public function page(string $issn): string
    {
        return match ($this) {
            self::Doaj => "https://doaj.org/toc/$issn",
            self::Medline => "https://www.ncbi.nlm.nih.gov/nlmcatalog/?term={$issn}%5BISSN%5D",
            self::Latindex => "https://latindex.org/latindex/Solr/Busqueda?idModBus=0&buscar=$issn&submit=Buscar",
        };
    }

    /** @throws ConnectionException|RuntimeException if there is no usable answer */
    public function knows(string $issn): bool
    {
        $response = Http::connectTimeout(5)->timeout(20)->get(match ($this) {
            self::Doaj => 'https://doaj.org/api/search/journals/issn%3A'.rawurlencode($issn),
            self::Medline => $this->page(rawurlencode($issn)).'&report=xml&format=text',
            self::Latindex => 'https://latindex.org/latindex/exportar/busquedaAvanzada/json/'.rawurlencode(json_encode(self::latindexSearch($issn), JSON_THROW_ON_ERROR)),
        })->throw();

        $answer = $this === self::Medline ? null : $response->json();

        return match (true) {
            $this === self::Doaj && is_int($answer['total'] ?? null) => $answer['total'] === 1,
            $this === self::Latindex && is_array($answer) => count($answer) === 1,
            // The XML comes as text inside of a page.
            $this === self::Medline && str_contains($response->body(), '<pre>') => str_contains(html_entity_decode($response->body()), '<ISSN'),
            default => throw new RuntimeException("Unexpected answer of $this->name."),
        };
    }

    /** @return array<string, string> all fields of its form have to be there */
    private static function latindexSearch(string $issn): array
    {
        return [
            'idMod' => '0', 'titulo' => '', 'otrostitulos' => '', 'issn' => $issn, 'tema' => '0', 'subtema' => '0', 'editorial' => '', 'idioma' => '0',
            'aInicio' => '', 'aFin' => '', 'region' => '0', 'pais' => '0', 'ciudad' => '', 'estado' => '', 'natPub' => '0', 'natOrg' => '0', 'situacion' => '0',
            'frecuencia' => '0', 'soporte' => '', 'arbitrada' => '', 'acc-abierto' => '', 'derechos-uso' => '', 'cob-pub' => '', 'cobertura' => '0', 'f_unico' => '',
            'send' => 'Buscar',
        ];
    }
}
