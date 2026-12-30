<?php

namespace App\Console\Commands;

use App\Onix\CodeList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use SimpleXMLElement;

/** For developers, when EDItEUR has published a new issue. It writes the files that CodeLists and Thema read. */
final class ImportCodes extends Command
{
    private const string THEMA = '214';

    protected $signature = 'omp:onix:import {file : The code lists of ONIX or the subjects of Thema, as XML from editeur.org} {locale : The language of the file, e.g. pt_BR}';

    protected $description = 'Take over the codes of ONIX or Thema in one language';

    public function handle(): int
    {
        $xml = new SimpleXMLElement(File::get($this->argument('file')));
        $isThema = (string) $xml->CodeListNumber === self::THEMA;

        $path = resource_path(($isThema ? 'thema' : 'onix')."/{$this->argument('locale')}.json");
        $content = $isThema ? $this->subjects($xml) : $this->lists($xml);
        File::put($path, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        $this->components->info("$path is up to date.");

        return self::SUCCESS;
    }

    /** @return array{issue: string, names: array<string, array<string, string>>, discontinued: array<string, list<string>>} */
    private function lists(SimpleXMLElement $xml): array
    {
        $names = $discontinued = [];

        foreach ($xml->CodeList as $list) {
            $number = (string) $list->CodeListNumber;

            if (CodeList::tryFrom((int) $number) === null) {
                continue;
            }

            foreach ($list->Code as $code) {
                $names[$number][(string) $code->CodeValue] = trim((string) $code->CodeDescription);

                if ((string) $code->DeprecatedNumber !== '') {
                    $discontinued[$number][] = (string) $code->CodeValue;
                }
            }
        }

        return ['issue' => (string) $xml->IssueNumber, 'names' => $names, 'discontinued' => $discontinued];
    }

    /** Without the qualifiers, which begin with a digit: they say more about a subject, but are none. @return array{version: string, names: array<string, string>} */
    private function subjects(SimpleXMLElement $xml): array
    {
        $names = [];

        foreach ($xml->ThemaCodes->Code as $code) {
            if (ctype_alpha(substr((string) $code->CodeValue, 0, 1))) {
                $names[(string) $code->CodeValue] = trim((string) $code->CodeDescription);
            }
        }

        return ['version' => (string) $xml->IssueNumber, 'names' => $names];
    }
}
