<?php

use Pkp\Core\Enums\GenreCategory as Category;

/*
| What the files of a submission can be, by key. A dependent file belongs to
| another one, like an image to a web page. What is supplementary does not count
| as a use of the book in the statistics.
*/

return [
    'APPENDIX' => ['name' => 'default.genres.appendix', 'category' => Category::Document, 'supplementary' => true],
    'BIBLIOGRAPHY' => ['name' => 'default.genres.bibliography', 'category' => Category::Document, 'supplementary' => true],
    'MANUSCRIPT' => ['name' => 'default.genres.manuscript', 'category' => Category::Document, 'required' => true],
    'CHAPTER' => ['name' => 'default.genres.chapter', 'category' => Category::Document],
    'GLOSSARY' => ['name' => 'default.genres.glossary', 'category' => Category::Document, 'supplementary' => true],
    'INDEX' => ['name' => 'default.genres.index', 'category' => Category::Document, 'supplementary' => true],
    'PREFACE' => ['name' => 'default.genres.preface', 'category' => Category::Document, 'supplementary' => true],
    'PROSPECTUS' => ['name' => 'default.genres.prospectus', 'category' => Category::Supplementary, 'supplementary' => true],
    'TABLE' => ['name' => 'default.genres.table', 'category' => Category::Artwork, 'supplementary' => true],
    'FIGURE' => ['name' => 'default.genres.figure', 'category' => Category::Artwork, 'supplementary' => true],
    'PHOTO' => ['name' => 'default.genres.photo', 'category' => Category::Artwork, 'supplementary' => true],
    'ILLUSTRATION' => ['name' => 'default.genres.illustration', 'category' => Category::Artwork, 'supplementary' => true],
    'IMAGE' => ['name' => 'default.genres.image', 'category' => Category::Artwork, 'dependent' => true, 'supports_file_variants' => true],
    'STYLE' => ['name' => 'default.genres.styleSheet', 'category' => Category::Document, 'dependent' => true],
    'OTHER' => ['name' => 'default.genres.other', 'category' => Category::Supplementary, 'supplementary' => true],
];
