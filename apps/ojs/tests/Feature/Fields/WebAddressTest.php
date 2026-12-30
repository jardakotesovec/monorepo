<?php

namespace Tests\Feature\Fields;

use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Tests\TestCase;

/** Readers click on them. */
final class WebAddressTest extends TestCase
{
    /** @param class-string $model */
    #[DataProvider('fields')]
    public function test_only_addresses_of_websites_are_accepted(string $model, string $name): void
    {
        $field = collect(app(FieldRegistry::class)->for($model))->sole(fn (Field $field) => $field->name === $name);
        $rules = $field->validationRules(['en']);
        $isValid = fn (string $value) => Validator::make([$field->jsonName() => $value], $rules)->passes();

        $this->assertTrue($isValid('https://example.org/a'));
        foreach (['data://text/html,<script>alert(1)</script>', 'data://text', 'vscode://file/etc/passwd', 'file:///etc/passwd', 'javascript://example.org/%0Aalert(1)'] as $address) {
            $this->assertFalse($isValid($address), $address);
        }
    }

    /** @return list<array{class-string, string}> */
    public static function fields(): array
    {
        return [
            [Contributor::class, 'url'], [Citation::class, 'url'], [Citation::class, 'open_alex'], [Citation::class, 'wikidata'], [DataCitation::class, 'url'],
            [Publication::class, 'license_url'], [Journal::class, 'publisher_url'], [Journal::class, 'license_url'], [Site::class, 'orcid_custom_redirect_base_url'],
        ];
    }
}
