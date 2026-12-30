<?php

namespace Tests\Feature\Content;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;

final class InstitutionApiTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/institutions';
    }

    public function test_an_institution_is_created_changed_and_deleted(): void
    {
        $this->actAs(Role::Manager);

        $id = $this->postJson($this->url, ['name' => ['en' => 'Charles University'], 'ror' => '024d6js02', 'ipRanges' => ['195.113.0.0/16', '10.0.0.1 - 10.0.0.9']])
            ->assertCreated()
            ->assertJson(['data' => ['ror' => 'https://ror.org/024d6js02', 'ipRanges' => ['195.113.0.0/16', '10.0.0.1 - 10.0.0.9'], 'can' => ['update' => true]]])
            ->json('data.id');

        $this->patchJson("$this->url/$id", ['name' => ['fr_CA' => 'Université']])->assertOk()->assertJsonCount(2, 'data.ipRanges')->assertJsonPath('data.name.en', 'Charles University');
        $this->patchJson("$this->url/$id", ['ror' => null, 'ipRanges' => []])->assertOk()->assertJsonPath('data.ror', null)->assertJsonPath('data.ipRanges', []);
        $this->deleteJson("$this->url/$id")->assertNoContent();
        $this->getJson("$this->url/$id")->assertNotFound();
        $this->assertSoftDeleted('institutions', ['institution_id' => $id]);
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);

        $this->postJson($this->url, ['ror' => 'https://example.org', 'ipRanges' => ['10.0.0.1', 'nonsense', '10.0.0.300', '10.0.0.1/40']])
            ->assertJsonValidationErrors(['name', 'ror', 'ipRanges.1', 'ipRanges.2', 'ipRanges.3'])
            ->assertJsonMissingValidationErrors(['ipRanges.0']);
    }

    public function test_the_list_is_ordered_and_searched_by_words(): void
    {
        $this->actAs(Role::Manager);
        $second = $this->institution('masaryk University Library');
        $first = $this->institution('Charles University');
        InstitutionIpRange::fromText('195.113.7.1')->forceFill(['institution_id' => $first->id])->save();
        Institution::factory()->create();

        $ids = fn (string $search) => $this->getJson("$this->url?search=".urlencode($search))->assertOk()->json('data.*.id');
        $this->assertSame([$first->id, $second->id], $ids(''));
        $this->assertSame([$second->id], $ids('library MASARYK'));
        $this->assertSame([$first->id], $ids('charles 195.113'));
        $this->assertSame([], $ids('%'));
    }

    public function test_who_may(): void
    {
        $id = $this->institution('A')->id;
        $this->getJson($this->url)->assertUnauthorized();

        $this->actAs(Role::SubscriptionManager);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.can.update', true);
        $this->patchJson("$this->url/$id", ['name' => ['en' => 'B']])->assertOk();
        $other = $this->postJson($this->url, ['name' => ['en' => 'C']])->assertCreated()->json('data.id');
        $this->deleteJson("$this->url/$other")->assertNoContent();

        foreach ([Role::SectionEditor, Role::Assistant, Role::Author, Role::Reviewer, Role::Reader] as $role) {
            $this->actAs($role);
            $this->getJson($this->url)->assertForbidden();
            $this->getJson("$this->url/$id")->assertForbidden();
            $this->postJson($this->url, ['name' => ['en' => 'D']])->assertForbidden();
            $this->patchJson("$this->url/$id", ['name' => ['en' => 'D']])->assertForbidden();
            $this->deleteJson("$this->url/$id")->assertForbidden();
        }
        $this->assertSame(['en' => 'B'], Institution::findOrFail($id)->name->all());

        // The settings of the journal are not needed for it.
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]));
        $this->patchJson("$this->url/$id", ['name' => ['en' => 'B']])->assertOk();

        $this->actAs(Role::Manager);
        $foreign = Institution::factory()->create()->id;
        $this->patchJson("$this->url/$foreign")->assertNotFound();
        $this->deleteJson("$this->url/$foreign")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_institution(): void
    {
        $this->actAs(Role::Manager);
        $this->institution('A');

        $this->assertSameQueries($this->url, fn () => Institution::factory()->count(4)->for($this->journal)->has(InstitutionIpRange::factory()->count(2), 'ipRanges')->create());
    }

    private function institution(string $name): Institution
    {
        return Institution::factory()->for($this->journal)->create(['name' => ['en' => $name]]);
    }
}
