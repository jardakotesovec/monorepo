<?php

namespace Pkp\Core\Testing;

use Dom\Element;
use Dom\HTMLDocument;
use DOMDocument;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Fields\FieldType;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\NavigationMenuItemAssignment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\UserComment;

/**
 * Writes a script into every text that the database holds, past all checks of the input, and looks whether a browser would
 * run it on any page, or in a link that the editorial pages make of an answer of the API.
 */
trait ChecksHostileValues
{
    use HasPublishedWork, ListsAddresses;

    /** As an address it runs, it ends an attribute, and as HTML it is an element that runs. */
    private const string HOSTILE = 'javascript:alert(66)//"\'><script>alert(66)</script><img src=x onerror=alert(66)>zymurgy';

    /** The theme that shows the pages, and what managers write as HTML for the head of all pages. */
    private const array LEFT_OUT = ['theme_plugin_path', 'custom_headers'];

    /** Columns of any table that hold what somebody typed in. */
    private const array COLUMNS = ['url', 'remote_url', 'label', 'comment_text', 'raw_citation', 'mailing_address', 'billing_address', 'ror', 'orcid_id'];

    /**
     * What this application has beside the core.
     *
     * @return list<Model> whose texts readers see
     */
    abstract private function contentsOf(Publication $publication): array;

    /** Themes other than that of new contexts. */
    public static function themes(): array
    {
        return ['the theme of new contexts' => [null]];
    }

    #[DataProvider('themes')]
    public function test_no_text_becomes_a_part_of_a_page(?string $theme): void
    {
        $publication = $this->publication();
        $ofVersion = ['publication_id' => $publication->id];
        $inContext = ['context_id' => $this->context->id];
        $contributor = Contributor::factory()->create($ofVersion);
        $category = Category::factory()->create($inContext);
        $publication->categories()->attach($category->id);
        $menu = NavigationMenu::factory()->create([...$inContext, 'area_name' => 'primary']);
        $link = NavigationMenuItem::factory()->create([...$inContext, 'type' => NavigationMenuItemType::RemoteUrl->value]);
        NavigationMenuItemAssignment::factory()->create(['navigation_menu_id' => $menu->id, 'navigation_menu_item_id' => $link->id]);
        $announcement = Announcement::factory()->create(['assoc_type' => $this->context->getMorphClass(), 'assoc_id' => $this->context->id]);
        $contents = [
            $this->context, Site::query()->sole(), $this->manager, $publication, $contributor, $category, $announcement,
            Affiliation::create(['author_id' => $contributor->id]),
            Citation::factory()->create($ofVersion),
            DataCitation::factory()->create($ofVersion),
            Funder::factory()->create(['submission_id' => $publication->submission_id]),
            Highlight::factory()->create($inContext),
            UserComment::factory()->create([...$ofVersion, 'user_id' => $this->manager->id, 'is_approved' => true]),
            ...NavigationMenuItem::query()->where($inContext)->get(),
            ...$this->contentsOf($publication),
        ];
        $this->context->update(['enabled' => true, 'enable_announcements' => true, 'num_announcements_homepage' => 5, 'enable_public_comments' => true, ...$theme ? ['theme_plugin_path' => $theme] : []]);
        $this->publish();
        array_map($this->poison(...), $contents);

        $ids = [...$this->idsOf($this->submission), 'id' => $announcement->id, 'announcement' => $announcement->id, 'path' => $category->path];

        foreach ([null, $this->manager] as $reader) {
            $showsTexts = [];

            foreach ($this->addressesOf($ids, urlencode(self::HOSTILE)) as $address) {
                $this->asGuest();
                $reader === null || $this->actingAs($reader, 'web')->withSession(['auth.password_confirmed_at' => now()->getTimestamp()]);
                $response = str_starts_with($address, '/api/') ? $this->getJson($address) : $this->get($address);
                $this->assertLessThan(500, $response->getStatusCode(), $address);
                $type = (string) $response->headers->get('Content-Type');
                $content = (string) $response->baseResponse->getContent();
                str_starts_with($type, 'text/html') && $this->assertSame([], $this->running($content), $address);
                str_contains($type, 'json') && $this->assertSame([], $this->runningLinks((array) $response->json()), $address);
                str_contains($type, 'xml') && $this->assertTrue(new DOMDocument()->loadXML($content), $address);
                $showsTexts[$address] = str_contains($content, 'zymurgy');
            }

            foreach (['', '/about', '/announcement', '/'.ApplicationDefinition::current()->workPath()."/{$this->submission->id}", '/oai?verb=ListRecords&metadataPrefix=oai_dc'] as $page) {
                $this->assertTrue($showsTexts["/{$this->context->path}$page"], $page);
            }
        }
    }

    /** As in a database that another version of the application filled: the columns and the rows of settings are written without the model. */
    private function poison(Model $model): void
    {
        $key = [$model->getKeyName() => $model->getKey()];
        $columns = array_intersect(self::COLUMNS, Schema::getColumnListing($model->getTable()));
        $columns === [] || DB::table($model->getTable())->where($key)->update(array_fill_keys($columns, self::HOSTILE));

        if (! method_exists($model, 'fieldDefinitions') || ! method_exists($model, 'getSettingsTable')) {
            return;
        }

        foreach ($model->fieldDefinitions() as $field) {
            $isText = in_array($field->type, [FieldType::String, FieldType::Html, FieldType::InlineHtml], true) && $field->store === null && ! $field->trusted && ! $field->encrypted;

            if ($isText && ! in_array($field->name, self::LEFT_OUT, true)) {
                DB::table($model->getSettingsTable())->updateOrInsert(
                    [...$key, 'setting_name' => $field->storageName, 'locale' => $field->localized ? 'en' : ''],
                    ['setting_value' => self::HOSTILE],
                );
            }
        }
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return list<string> what the editorial pages would make a link of that runs the script
     */
    private function runningLinks(array $data): array
    {
        return array_keys(array_filter(
            Arr::dot($data),
            fn (mixed $value, string $name) => preg_match('/(url|orcid|ror|openAlex|wikidata)(\.\w+)?$/i', $name) === 1 && str_starts_with(ltrim((string) json_encode($value), ' "'), 'javascript:'),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /** @return list<string> the elements and attributes with which a browser would run the script */
    private function running(string $html): array
    {
        $found = [];

        foreach (HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll('*') as $element) {
            /** @var Element $element */
            if ($element->localName === 'script' && trim($element->textContent) === 'alert(66)') {
                $found[] = '<script>';
            }

            foreach ($element->attributes as $attribute) {
                $isAddress = in_array($attribute->name, ['href', 'src', 'action', 'formaction', 'data'], true);

                if (str_contains($attribute->value, 'alert(66)') && (str_starts_with($attribute->name, 'on') || $isAddress && str_starts_with(ltrim($attribute->value), 'javascript:'))) {
                    $found[] = "<$element->localName $attribute->name=\"$attribute->value\">";
                }
            }
        }

        return $found;
    }
}
