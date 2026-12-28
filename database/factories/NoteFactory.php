<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Note> */
final class NoteFactory extends Factory
{
    protected $model = Note::class;

    public function definition(): array
    {
        return [
            'assoc_type' => (new Submission)->getMorphClass(),
            'assoc_id' => Submission::factory(),
            'user_id' => User::factory(),
            'contents' => '<p>'.fake()->sentence().'</p>',
            'is_headnote' => false,
        ];
    }
}
