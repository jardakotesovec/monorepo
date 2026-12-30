<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Vocabulary;
use Pkp\Core\Models\VocabularyEntry;

/** @extends Factory<VocabularyEntry> */
final class VocabularyEntryFactory extends Factory
{
    protected $model = VocabularyEntry::class;

    public function definition(): array
    {
        return [
            'controlled_vocab_id' => Vocabulary::factory(),
            'seq' => 1,
            'name' => ['en' => fake()->word()],
        ];
    }
}
