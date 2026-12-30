<?php

namespace Tests\Feature;

use App\Models\Representative;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Submission;
use Tests\TestCase;

/** Whom a book is for, and who sells it: the same in all its versions. */
final class MarketingTest extends TestCase
{
    private const array SUPPLIER = [
        'isSupplier' => true, 'role' => '02', 'name' => 'Books by Bicycle', 'representativeIdType' => '06', 'representativeIdValue' => '0614141000012',
        'phone' => '604 555 0111', 'email' => 'supplier@example.org', 'url' => 'https://example.org/supplier',
    ];

    public function test_representatives_are_added_changed_and_deleted(): void
    {
        $this->as($this->editor);
        $supplier = $this->postJson($this->to('representatives'), self::SUPPLIER)->assertCreated()->assertJson(['data' => self::SUPPLIER])->json('data.id');
        $agent = $this->postJson($this->to('representatives'), ['isSupplier' => false, 'role' => '08', 'name' => 'Agents of Vancouver'])->assertCreated()->assertJsonPath('data.email', null)->json('data.id');

        $this->patchJson($this->to("representatives/$agent"), ['name' => 'Agents of Quebec', 'phone' => '418'])->assertOk()->assertJsonPath('data.role', '08');
        $this->patchJson($this->to("representatives/$supplier"), ['isSupplier' => false, 'role' => '05'])->assertOk()->assertJsonPath('data.isSupplier', false);
        $this->getJson($this->to('representatives'))->assertOk()->assertJsonPath('data.*.name', ['Books by Bicycle', 'Agents of Quebec']);

        $this->deleteJson($this->to("representatives/$agent"))->assertNoContent();
        $this->getJson($this->to('representatives'))->assertOk()->assertJsonPath('data.*.id', [$supplier]);
    }

    public function test_a_representative_has_a_name_and_a_role_of_its_kind(): void
    {
        $this->as($this->editor);
        $this->postJson($this->to('representatives'), [])->assertJsonValidationErrors(['isSupplier', 'role', 'name']);
        // 12 is a distributor.
        $this->postJson($this->to('representatives'), ['isSupplier' => false, 'role' => '12', 'name' => 'Moss'])->assertJsonValidationErrors('role');
        $this->postJson($this->to('representatives'), [...self::SUPPLIER, 'email' => 'nobody', 'url' => 'www.example.org', 'representativeIdType' => 'GLN'])
            ->assertJsonValidationErrors(['email', 'url', 'representativeIdType']);

        $supplier = $this->postJson($this->to('representatives'), [...self::SUPPLIER, 'role' => '12'])->assertCreated()->json('data.id');
        $this->patchJson($this->to("representatives/$supplier"), ['isSupplier' => false, 'role' => '12'])->assertJsonValidationErrors('role');
        $this->patchJson($this->to("representatives/$supplier"), ['isSupplier' => false])->assertJsonValidationErrors('role');
        $this->patchJson($this->to("representatives/$supplier"), ['name' => ''])->assertJsonValidationErrors('name');
    }

    public function test_one_that_a_market_names_stays(): void
    {
        $agent = Representative::create(['submission_id' => $this->submission->id, 'role' => '08', 'name' => 'Agents of Vancouver', 'is_supplier' => false]);
        $market = $this->addFormat('PDF')->markets()->create([
            'countries_included' => ['CA'], 'agent_id' => $agent->id, 'market_date_role' => '01', 'market_date_format' => '05', 'market_date' => '2027', 'price' => '10',
        ]);

        $this->as($this->editor)->deleteJson($this->to("representatives/$agent->id"))->assertConflict()->assertJsonPath('code', 'representative_in_use');
        $this->patchJson($this->to("representatives/$agent->id"), ['isSupplier' => true, 'role' => '02'])->assertConflict();
        $this->patchJson($this->to("representatives/$agent->id"), ['isSupplier' => false, 'role' => '05'])->assertOk();

        $market->delete();
        $this->deleteJson($this->to("representatives/$agent->id"))->assertNoContent();
    }

    public function test_assistants_look_after_representatives_and_authors_do_not_see_them(): void
    {
        $marketing = $this->person('Mara', 'Seller', 'marketing');
        $this->addParticipant($marketing, 'marketing');
        $id = $this->as($marketing)->postJson($this->to('representatives'), self::SUPPLIER)->assertCreated()->json('data.id');

        $this->as($this->author)->getJson($this->to('representatives'))->assertForbidden();
        $this->postJson($this->to('representatives'), self::SUPPLIER)->assertForbidden();
        $this->patchJson($this->to("representatives/$id"), ['name' => 'Mine'])->assertForbidden();
        $this->deleteJson($this->to("representatives/$id"))->assertForbidden();
        $this->guest()->getJson($this->to('representatives'))->assertUnauthorized();

        $other = Submission::factory()->create(['context_id' => $this->press->id]);
        $this->as($this->manager)->patchJson($this->url("submissions/$other->id/representatives/$id"), ['name' => 'Moss'])->assertNotFound();
    }

    public function test_a_book_says_whom_it_is_for(): void
    {
        $audience = ['audience' => '05', 'audienceRangeQualifier' => '11', 'audienceRangeFrom' => 'K', 'audienceRangeTo' => '12', 'audienceRangeExact' => null];
        $this->as($this->editor)->patchJson($this->to('book'), $audience)->assertOk()->assertJson(['data' => $audience]);
        $this->getJson($this->to())->assertOk()->assertJson(['data' => $audience]);
        // An upgrade finds them there.
        $this->assertSame(
            ['audience' => '05', 'audienceRangeFrom' => 'K', 'audienceRangeQualifier' => '11', 'audienceRangeTo' => '12'],
            DB::table('submission_settings')->where('submission_id', $this->submission->id)->whereLike('setting_name', 'audience%')->orderBy('setting_name')->pluck('setting_value', 'setting_name')->all(),
        );

        $this->patchJson($this->to('book'), ['audience' => null])->assertOk()->assertJsonPath('data.audience', null)->assertJsonPath('data.audienceRangeFrom', 'K');
        $this->patchJson($this->to('book'), ['audience' => 'children', 'audienceRangeFrom' => '5', 'audienceRangeTo' => '99'])
            ->assertJsonValidationErrors(['audience', 'audienceRangeTo'])->assertJsonMissingValidationErrors('audienceRangeFrom');
        $this->as($this->author)->patchJson($this->to('book'), ['audience' => '01'])->assertForbidden();
    }
}
