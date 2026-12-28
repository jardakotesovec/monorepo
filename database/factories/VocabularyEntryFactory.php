<?php

namespace Database\Factories;

use App\Models\Vocabulary;
use App\Models\VocabularyEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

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
