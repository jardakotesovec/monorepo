<?php

namespace Database\Factories;

use App\Enums\VocabularyType;
use App\Models\Publication;
use App\Models\Vocabulary;
use App\Support\AssocType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Vocabulary> */
final class VocabularyFactory extends Factory
{
    protected $model = Vocabulary::class;

    public function definition(): array
    {
        return [
            'symbolic' => VocabularyType::Keywords,
            'assoc_type' => array_search(Publication::class, AssocType::MODELS, true),
            'assoc_id' => Publication::factory(),
        ];
    }
}
