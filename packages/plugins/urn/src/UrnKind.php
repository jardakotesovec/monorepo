<?php

namespace Urn;

use Pkp\Core\Models\Model;

/** One kind of things that can have a URN, with its settings. */
final readonly class UrnKind
{
    /** Name of the setting that switches it on. */
    public string $switch;

    /** Name of the setting with its own pattern. */
    public string $pattern;

    /**
     * @param  string  $name  as in IdentifiedKind
     * @param  class-string<Model>  $model
     * @param  string  $word  in the names of its settings, "chapter" for `for_chapters` and `chapter_pattern`
     * @param  string  $storedAs  the same in version 3, "Chapter" for `enableChapterURN` and `urnChapterSuffixPattern`
     * @param  string  $texts  last part of the name of its text beside the pattern, "chapters"
     * @param  string  $default  the pattern if the context has none of its own
     */
    public function __construct(
        public string $name,
        public string $model,
        string $word,
        public string $storedAs,
        public string $texts,
        public string $default,
    ) {
        $this->switch = "for_{$word}s";
        $this->pattern = "{$word}_pattern";
    }
}
