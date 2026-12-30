<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Vocabulary;
use Pkp\Core\Support\AssocType;

/** @extends Factory<Vocabulary> */
final class VocabularyFactory extends Factory
{
    protected $model = Vocabulary::class;

    public function definition(): array
    {
        return [
            'symbolic' => VocabularyType::Keywords,
            'assoc_type' => AssocType::of(Publication::class),
            'assoc_id' => Publication::factory(),
        ];
    }
}
