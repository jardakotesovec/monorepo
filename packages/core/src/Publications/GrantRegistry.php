<?php

namespace Pkp\Core\Publications;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Models\Context;

/** The grants that Zenodo knows, to find out whether somebody made a mistake in the number of one. */
final readonly class GrantRegistry
{
    /** Funders whose grants are there. Of others nothing is known. */
    private const array FUNDERS = [
        '05k73zm37', // Research Council of Finland
        '00rbzpz17', // French National Research Agency
        '05mmh0f86', // Australian Research Council
        '03zj4c476', // Aligning Science Across Parkinson's
        '01gavpb45', // Canadian Institutes of Health Research
        '00k4n6c32', // European Commission
        '02k4b9v70', // European Environment Agency
        '00snfqn58', // Portuguese Science and Technology Foundation
        '013tf3c58', // Austrian Science Fund
        '03m8vkq32', // The French National Cancer Institute
        '03n51vw80', // Croatian Science Foundation
        '02ar66p97', // Latvian Council of Science
        '01znas443', // Ministry of Education, Science and Technological Development of the Republic of Serbia
        '011kf5r70', // National Health and Medical Research Council
        '01cwqze88', // National Institutes of Health
        '01h531d29', // Natural Sciences and Engineering Research Council of Canada
        '021nxhr62', // National Science Foundation
        '04jsz6e67', // Dutch Research Council
        '00dq2kk65', // Research Councils UK
        '0271asj38', // Science Foundation Ireland
        '00yjd3n13', // Swiss National Science Foundation
        '006cvnv84', // Social Science Research Council
        '04w9kkr77', // Scientific and Technological Research Council of Turkey
        '00x0z1472', // Templeton World Charity Foundation
        '001aqnf71', // UK Research and Innovation
        '029chgv08', // Wellcome Trust
    ];

    /**
     * @param  array<int, string>  $numbers
     * @return list<int> the keys of those that the funder never gave. Empty if nobody can tell
     */
    public function unknown(Context $context, string $ror, array $numbers): array
    {
        $funder = basename($ror);

        if ($numbers === [] || ! $context->funder_grant_validation || config('pkp.sandbox') || ! in_array($funder, self::FUNDERS, true)) {
            return [];
        }

        $answers = Http::pool(fn (Pool $pool) => array_map(fn (int $key) => $pool->as((string) $key)->timeout(5)->acceptJson()
            ->get('https://zenodo.org/api/awards', ['funders' => $funder, 'q' => $numbers[$key]]), array_keys($numbers)));

        return array_values(array_filter(array_keys($numbers), function (int $key) use ($answers, $numbers) {
            $answer = $answers[$key];
            $found = $answer instanceof Response && $answer->successful() ? $answer->json('hits.hits') : null;

            return is_array($found) && ! in_array($numbers[$key], array_map(strval(...), array_column($found, 'number')), true);
        }));
    }
}
