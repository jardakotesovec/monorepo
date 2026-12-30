<?php

namespace App\Http\Requests\Publications;

use App\Jats\JatsArticle;
use Closure;
use Pkp\Core\Files\MimeType;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Xml\XmlDocument;

final class SaveJatsRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['uploadId' => [...$this->uploadRules(), function (string $attribute, mixed $value, Closure $fail) {
            if ($this->upload() && ! MimeType::isXml($this->upload()->file_type)) {
                $fail('validator.mimes')->translate(['values' => 'XML']);
            } elseif ($this->upload() && ! $this->isJats(app(Uploads::class)->path($this->upload(), absolute: true))) {
                $fail(__('publication.jats.notJats'));
            }
        }]];
    }

    /** Readers get it as it is, so at least it has to be an article in XML. */
    private function isJats(string $path): bool
    {
        $document = XmlDocument::read((string) file_get_contents($path), base_path(JatsArticle::DIRECTORY));

        return $document?->documentElement?->localName === 'article';
    }
}
