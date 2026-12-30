<?php

use Pkp\Core\Enums\GenreCategory as Category;

/*
| What the files of a submission can be, by key. A dependent file belongs to
| another one, like an image to a web page.
*/

return [
    'SUBMISSION' => ['name' => 'default.genres.preprint', 'category' => Category::Document, 'required' => true],
    'RESEARCHINSTRUMENT' => ['name' => 'default.genres.researchInstrument', 'category' => Category::Supplementary, 'supplementary' => true],
    'RESEARCHMATERIALS' => ['name' => 'default.genres.researchMaterials', 'category' => Category::Supplementary, 'supplementary' => true],
    'RESEARCHRESULTS' => ['name' => 'default.genres.researchResults', 'category' => Category::Supplementary, 'supplementary' => true],
    'TRANSCRIPTS' => ['name' => 'default.genres.transcripts', 'category' => Category::Supplementary, 'supplementary' => true],
    'DATAANALYSIS' => ['name' => 'default.genres.dataAnalysis', 'category' => Category::Supplementary, 'supplementary' => true],
    'DATASET' => ['name' => 'default.genres.dataSet', 'category' => Category::Supplementary, 'supplementary' => true],
    'SOURCETEXTS' => ['name' => 'default.genres.sourceTexts', 'category' => Category::Supplementary, 'supplementary' => true],
    'MULTIMEDIA' => ['name' => 'default.genres.multimedia', 'category' => Category::Document, 'dependent' => true],
    'IMAGE' => ['name' => 'default.genres.image', 'category' => Category::Artwork, 'dependent' => true, 'supports_file_variants' => true],
    'STYLE' => ['name' => 'default.genres.styleSheet', 'category' => Category::Document, 'dependent' => true],
    'OTHER' => ['name' => 'default.genres.other', 'category' => Category::Supplementary, 'supplementary' => true],
];
