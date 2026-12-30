<?php

namespace Tests\Feature\Fields;

use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Models\VocabularyEntry;
use Pkp\Core\Support\Localized;
use Pkp\Core\Support\Term;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class VocabularyFieldsTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<array{int, float, string, string}> */
    private function entries(): array
    {
        return DB::table('controlled_vocab_entries')
            ->join('controlled_vocab_entry_settings', 'controlled_vocab_entry_settings.controlled_vocab_entry_id', 'controlled_vocab_entries.controlled_vocab_entry_id')
            ->where('setting_name', 'name')
            ->orderBy('locale')->orderBy('seq')
            ->get()->map(fn ($row) => [$row->controlled_vocab_entry_id, (float) $row->seq, $row->locale, $row->setting_value])->all();
    }

    public function test_terms_are_kept_per_language_and_in_order(): void
    {
        $id = Publication::factory()->create([
            'keywords' => ['en' => ['pigs', ['name' => 'Food', 'source' => 'AGROVOC', 'identifier' => 'c_3025']], 'fr_CA' => ['porcs']],
            'subjects' => ['en' => ['Biology']],
        ])->id;

        $publication = Publication::findOrFail($id);

        $this->assertInstanceOf(Localized::class, $publication->keywords);
        $this->assertSame('pigs, Food', (string) $publication->keywords);
        $this->assertEquals(new Term('Food', 'AGROVOC', 'c_3025'), $publication->keywords->in('en')[1]);
        $this->assertSame('porcs', $publication->keywords->in('fr_CA')[0]->name);
        $this->assertSame('Biology', (string) $publication->subjects);
        $this->assertTrue($publication->disciplines->isEmpty());
        $this->assertSame(
            '{"en":[{"name":"Biology","source":null,"identifier":null}]}',
            json_encode($publication->subjects),
        );
        $this->assertDatabaseHas('controlled_vocabs', ['symbolic' => 'submissionKeyword', 'assoc_type' => 1048588, 'assoc_id' => $id]);
    }

    public function test_input_is_tidied_up(): void
    {
        $publication = Publication::factory()->create(['keywords' => ['en' => [' pigs ', 'pigs', '', ['name' => 'x', 'identifier' => '1']], 'fr_CA' => []]]);

        $this->assertEquals(['en' => [new Term('pigs'), new Term('x')]], $publication->keywords->all());
        $this->expectException(InvalidArgumentException::class);
        $publication->keywords = ['pigs'];
    }

    public function test_only_differences_are_written(): void
    {
        $publication = Publication::factory()->create(['keywords' => ['en' => ['a', 'b', 'c'], 'fr_CA' => ['z']]])->fresh();
        [$a, $b, $c, $z] = array_column($this->entries(), 0);

        $publication->keywords = ['en' => ['a', 'c', 'd'], 'fr_CA' => ['z']];
        $this->assertTrue($publication->isDirty('keywords'));
        $publication->save();
        $this->assertFalse($publication->isDirty());
        $this->assertTrue($publication->wasChanged('keywords'));

        $after = $this->entries();
        $this->assertSame([[$a, 1.0, 'en', 'a'], [$c, 2.0, 'en', 'c'], [$after[2][0], 3.0, 'en', 'd'], [$z, 1.0, 'fr_CA', 'z']], $after);
        $this->assertNotContains($after[2][0], [$a, $b, $c, $z]);
        $this->assertSame('a, c, d', (string) $publication->fresh()->keywords);

        DB::enableQueryLog();
        $publication->update(['keywords' => ['fr_CA' => ['z'], 'en' => ['a', 'c', 'd']]]);
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_patch_changes_one_language_and_null_empties(): void
    {
        $publication = Publication::factory()->create(['keywords' => ['en' => ['a'], 'fr_CA' => ['z']], 'subjects' => ['en' => ['s']]]);

        $publication->patch(['keywords' => ['fr_CA' => [['name' => 'y']]]])->save();
        $this->assertSame(['a', 's', 'y'], array_column($this->entries(), 3));

        $publication->patch(['keywords' => null])->save();
        $this->assertSame(['s'], array_column($this->entries(), 3));
    }

    public function test_an_entry_with_several_languages_is_split_when_it_changes(): void
    {
        $publication = Publication::factory()->create(['keywords' => ['en' => ['pigs']]]);
        VocabularyEntry::query()->sole()->patch(['name' => ['fr_CA' => 'porcs']])->save();

        $publication = $publication->fresh();
        $this->assertSame('porcs', $publication->keywords->in('fr_CA')[0]->name);

        $publication->patch(['keywords' => ['en' => ['pigs', 'cows']]])->save();
        $this->assertSame([[1.0, 'en', 'pigs'], [2.0, 'en', 'cows'], [1.0, 'fr_CA', 'porcs']], array_map(fn ($row) => array_slice($row, 1), $this->entries()));
    }

    public function test_a_copy_gets_its_own_terms(): void
    {
        $publication = Publication::factory()->create(['keywords' => ['en' => ['a', 'b']]])->fresh();
        $publication->load('termRows');

        $copy = $publication->replicate();
        $copy->save();
        $without = $publication->replicate(['keywords']);
        $without->save();
        $copy->update(['keywords' => ['en' => ['b']]]);

        $this->assertSame('a, b', (string) $publication->fresh()->keywords);
        $this->assertSame('b', (string) $copy->fresh()->keywords);
        $this->assertTrue($without->keywords->isEmpty());
    }

    public function test_a_list_takes_one_query_and_must_be_loaded(): void
    {
        Publication::factory()->count(3)->create(['keywords' => ['en' => ['a', 'b']], 'subjects' => ['en' => ['s']]]);

        DB::enableQueryLog();
        $publications = Publication::query()->with('termRows')->whereHas('vocabularies.entries', fn ($entries) => $entries->whereField('name', 'b'))->get();
        $this->assertSame(['a, b s', 'a, b s', 'a, b s'], $publications->map(fn ($publication) => "$publication->keywords $publication->subjects")->all());
        $this->assertCount(3, DB::getQueryLog(), 'publications, settings, terms');

        $this->expectException(LazyLoadingViolationException::class);
        Publication::query()->whereHas('vocabularies')->get()[0]->keywords;
    }

    public function test_terms_are_validated(): void
    {
        $rules = Publication::field('keywords')->validationRules(['en', 'fr_CA']);

        $this->assertTrue(validator(['keywords' => ['en' => [['name' => 'a', 'source' => null, 'identifier' => null]], 'fr_CA' => null]], $rules)->passes());
        $this->assertSame(['keywords.en.0.name'], validator(['keywords' => ['en' => [['source' => 'x']]]], $rules)->errors()->keys());
        $this->assertTrue(validator(['keywords' => ['de' => []]], $rules)->fails());
    }

    public function test_reviewers_share_the_entries_of_their_interests(): void
    {
        $ana = User::factory()->create(['interests' => ['ecology', ' maths ', 'ecology']]);
        $ben = User::factory()->create(['interests' => ['maths']]);

        $this->assertSame(['ecology', 'maths'], $ana->fresh()->interests);
        $this->assertSame(['maths'], $ben->fresh()->interests);
        $this->assertCount(2, $this->entries());

        $link = DB::table('user_interests')->where('user_id', $ana->id)->orderByDesc('user_interest_id')->value('user_interest_id');
        $ana->update(['interests' => ['maths', 'history']]);
        $this->assertSame(['maths', 'history'], $ana->fresh()->interests);
        $this->assertDatabaseHas('user_interests', ['user_interest_id' => $link]);
        $this->assertCount(2, VocabularyEntry::query()->whereField('name', 'maths')->sole()->interestedUsers);
        $this->assertTrue(User::query()->whereHas('interestEntries', fn ($entries) => $entries->whereField('name', 'history'))->sole()->is($ana));

        $ana->update(['interests' => null]);
        $this->assertSame([], $ana->fresh()->interests);
        $this->assertSame(['maths'], $ben->fresh()->interests);
        $this->assertDatabaseHas('controlled_vocabs', ['symbolic' => 'interest', 'assoc_type' => 0, 'assoc_id' => null]);
    }
}
