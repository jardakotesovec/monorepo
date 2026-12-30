<?php

namespace NativeXml\Import;

use Pkp\Core\Files\OwnsOneFile;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Rules\UrlPath;

/** Takes what a galley and a publication format have in common out of the file. */
final readonly class Representations
{
    /**
     * @param  int  $position  among those of the version, for files that do not say it
     * @param  Model  $representation  a new one of the version, with its name and what else only the application knows
     * @return array<string, SubmissionFile> its files, by their number in the file
     */
    public function take(Element $element, int $position, Publication $publication, Model $representation, SubmissionFiles $files, Session $session): array
    {
        $path = $session->valid($element->attribute('url_path'), [new UrlPath]);

        if ($path !== null && $publication->representations()->where('url_path', $path)->exists()) {
            $session->warning('plugins.importexport.native.import.warning.pathInUse', ['path' => $path]);
            $path = null;
        }

        $address = $session->valid($element->child('remote')?->attribute('src'), ['url:http,https', 'max:2047']);

        $representation->fill([
            'url_path' => $path,
            'is_approved' => Session::isTrue($element->attribute('approved')),
            'seq' => Session::seq($element->text('seq'), $position),
            'remote_url' => $address,
            'publisher_id' => $session->identifiers->publisherId($element),
            'doi_id' => $session->identifiers->doi($element, $session)?->id,
        ])->save();
        $session->identifiers->takeFurther($element, $representation, $session);
        $session->pluginFields->take($element, $representation, $session);

        $numbers = array_filter(array_map(fn (Element $reference) => $reference->attribute('id'), $element->all('submission_file_ref')), filled(...));
        $given = [];

        foreach (array_slice($numbers, 0, match (true) {
            $address !== null => 0,
            $representation instanceof OwnsOneFile => 1,
            default => null,
        }) as $number) {
            if ($file = $files->giveTo($representation, $number)) {
                $given[$number] = $file;
            } else {
                $session->error('plugins.importexport.native.import.error.fileMissing', ['name' => array_first($element->localized('name', $publication->submission->locale))]);
            }
        }

        return $given;
    }
}
