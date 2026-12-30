<?php

namespace Tests\Feature;

use App\Onix\CodeList;
use App\Onix\CodeLists;
use App\Onix\Thema;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class CodeListsTest extends TestCase
{
    public function test_every_language_has_every_list_with_the_same_codes(): void
    {
        $numbers = array_column(CodeList::cases(), 'value');
        $languages = array_map(fn (string $path) => basename($path, '.json'), File::glob(resource_path('onix/*.json')));
        $this->assertSame(['en', 'es', 'fi', 'it', 'nb_NO'], $languages);
        $english = File::json(resource_path('onix/en.json'));

        foreach ($languages as $language) {
            $lists = File::json(resource_path("onix/$language.json"));
            $this->assertEqualsCanonicalizing($numbers, array_keys($lists['names']), $language);
            $this->assertEqualsCanonicalizing(array_map(array_keys(...), $english['names']), array_map(array_keys(...), $lists['names']), $language);
            $this->assertEqualsCanonicalizing([$english['issue'], $english['discontinued']], [$lists['issue'], $lists['discontinued']], $language);
        }

        $codes = app(CodeLists::class);
        $this->assertSame('Hardback', $codes->name(CodeList::ProductForms, 'BB'));
        $this->assertSame('Hardback', $codes->name(CodeList::ProductForms, 'BB', 'fr'));
        $this->assertNotSame('Hardback', $codes->name(CodeList::ProductForms, 'BB', 'es'));
        $this->assertNull($codes->name(CodeList::ProductForms, 'B9'));
        $this->assertNull($codes->name(CodeList::ProductForms, null));
    }

    public function test_forms_get_the_lists_that_they_ask_for_in_the_language_of_the_user(): void
    {
        $lists = $this->as($this->author)->getJson($this->url('codeLists?names[]=measureUnits&names[]=identificationCodeTypes'))->assertOk()
            ->assertJsonCount(8, 'data.measureUnits')->json('data');

        $this->assertContains(['code' => '02', 'name' => 'ISBN-10', 'isDiscontinued' => true], $lists['identificationCodeTypes']);
        $this->assertContains(['code' => '15', 'name' => 'ISBN-13', 'isDiscontinued' => false], $lists['identificationCodeTypes']);
        $this->getJson($this->url('codeLists?names[]=colours'))->assertJsonValidationErrors('names.0');
        $this->getJson($this->url('codeLists'))->assertJsonValidationErrors('names');
        $this->guest()->getJson($this->url('codeLists?names[]=measureUnits'))->assertUnauthorized();
    }

    public function test_thema_is_searched_by_code_and_by_name(): void
    {
        $thema = new Thema;
        $this->assertCount(19, File::glob(resource_path('thema/*.json')));
        $this->assertSame('1.6', $thema->version('fr'));

        $this->assertSame(['FJ', 'FJD', 'FJH'], array_slice(array_keys($thema->search('fj', 'en')), 0, 3));
        $this->assertSame('PSTH', array_key_first($thema->search('PSTH', 'en')));
        $first = array_key_first($thema->search('bryology', 'en'));
        $this->assertStringContainsStringIgnoringCase('bryology', $thema->search('bryology', 'en')[$first]);
        $this->assertCount(30, $thema->search('', 'en'));
        $this->assertSame([], $thema->search('no such subject', 'en'));
        $this->assertNotSame($thema->search('AB', 'en')['AB'], $thema->search('AB', 'fr')['AB']);

        $this->assertTrue($thema->has('FJH'));
        $this->assertFalse($thema->has('1KBC'), 'A qualifier is no subject.');
        $this->assertSame([['F', 'FJ'], ['F', 'FJH'], ['FJ', 'FJH']], $thema->overlaps(['F', 'FJ', 'AB', 'FJH']));
    }

    public function test_a_new_issue_is_taken_over_from_the_file_of_editeur(): void
    {
        File::partialMock()->shouldReceive('get')->with('issue-99.xml')->andReturn(<<<'XML'
            <ONIXCodeTable><IssueNumber>99</IssueNumber>
              <CodeList><CodeListNumber>50</CodeListNumber>
                <Code><CodeValue>mm</CodeValue><CodeDescription>Millimeters</CodeDescription><DeprecatedNumber/></Code>
                <Code><CodeValue>10</CodeValue><CodeDescription>Ells</CodeDescription><DeprecatedNumber>98</DeprecatedNumber></Code>
              </CodeList>
              <CodeList><CodeListNumber>17</CodeListNumber><Code><CodeValue>A01</CodeValue><CodeDescription>By (author)</CodeDescription></Code></CodeList>
            </ONIXCodeTable>
            XML);
        File::shouldReceive('put')->once()->withArgs(function (string $path, string $content) {
            $this->assertSame(resource_path('onix/en.json'), $path);
            $this->assertSame(['issue' => '99', 'names' => [50 => ['mm' => 'Millimeters', 10 => 'Ells']], 'discontinued' => [50 => ['10']]], json_decode($content, true));

            return true;
        });

        $this->artisan('omp:onix:import', ['file' => 'issue-99.xml', 'locale' => 'en'])->assertSuccessful();
    }
}
